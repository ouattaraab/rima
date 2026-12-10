<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Models\Order;
use App\Domain\User\Models\User;
use App\Domain\Vehicle\Services\VehicleTagService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * F06 — Choix et suivi du financement (CDC PRIMA Phase 2 §5.6).
 *
 * BPMN tripartite :
 *   - Validateur DFC approuve le mode + dérogation motivée
 *   - Gestionnaire DFC gère banque, contrats, bon de financement
 *   - Gestionnaire DLA transmet le dossier fonds propres à DL/Achats
 *   - PRIMA calcule la fin théorique et alerte DFC si contrat/bon tarde
 *
 * Règles de gestion :
 *   RG-F06-01  Par principe véhicules = crédit-bail, motos = fonds propres
 *   RG-F06-02  En crédit-bail, UNE seule banque par commande
 *   RG-F06-03  Jalons datés + statut tag "Gage"
 *   RG-F06-04  Fonds propres : réf J@DE + pro forma obligatoires + tag "Fonds propre"
 *   RG-F06-05  PRIMA calcule date théorique fin = début prélèvement + durée (F21)
 *
 * Contrôles :
 *   CT-F06-01  Banque non attribuée crédit-bail → BLOQUE envoi mail
 *   CT-F06-02  Réf J@DE inexistante ou déjà utilisée → BLOQUE saisie
 *   CT-F06-03  Bon J@DE ou bon financement absent → BLOQUE clôture F14
 */
class FinancingService
{
    public function __construct(
        protected PrmResolver $prm,
        protected VehicleTagService $tagService,
    ) {
    }

    /**
     * RG-F06-01 : mode par défaut selon la nature majoritaire des lignes.
     * Toutes Moto → fonds_own ; sinon crédit-bail (y compris mixte).
     */
    public function defaultModeForOrder(Order $order): string
    {
        $natures = $order->lines()
            ->join('program_lines', 'program_lines.id', '=', 'order_lines.program_line_id')
            ->pluck('program_lines.nature');

        $hasMoto = $natures->contains('Moto');
        $hasVehicule = $natures->contains('Vehicule');

        if ($hasMoto && !$hasVehicule) {
            return 'funds_own';
        }
        return 'credit_bail';
    }

    public function isDefaultMode(Order $order, string $mode): bool
    {
        return $this->defaultModeForOrder($order) === $mode;
    }

    /**
     * Crée le financement attaché à une commande.
     *
     * Bug deadlock F05/F06 corrigé : le financement peut être créé dès le brouillon
     * (F05::markSent() exige un financement crédit-bail APPROUVÉ avant envoi).
     *
     * BPMN : création en approval_status=pending_validator_dfc (sauf si approver rôle = Validateur DFC).
     */
    public function create(Order $order, array $data): Financing
    {
        if (!in_array($order->status, ['draft', 'pending_dcgfl_signature', 'sent', 'ack_received'], true)) {
            throw new RuntimeException('Le financement doit être créé avant livraison effective.');
        }

        $mode = $data['mode'];

        // RG-F06-01 : dérogation obligatoire si mode != défaut
        if (!$this->isDefaultMode($order, $mode) && empty($data['derogation_motif'])) {
            throw new RuntimeException('RG-F06-01 : dérogation motivée obligatoire pour mode hors défaut (véhicule=crédit-bail, moto=fonds propres).');
        }

        // RG-F06-02 : banque obligatoire en crédit-bail dès la création
        if ($mode === 'credit_bail' && empty($data['bank_id'])) {
            throw new RuntimeException('RG-F06-02 : banque obligatoire pour un crédit-bail.');
        }

        // RG-F06-02 bis : 1 seul financement actif par commande (indépendant de l'index unique DB)
        if (Financing::where('order_id', $order->id)->where('approval_status', '!=', 'rejected')->exists()) {
            throw new RuntimeException('Un financement existe déjà pour cette commande (rejetez-le d\'abord).');
        }

        return DB::transaction(function () use ($order, $mode, $data) {
            // Auto-approbation si l'utilisateur courant est un Validateur DFC
            $isValidator = Auth::user()?->hasAnyRole(['validateur_dfc', 'admin_sodeci']) ?? false;

            $financing = Financing::create([
                'order_id' => $order->id,
                'mode' => $mode,
                'approval_status' => $isValidator ? 'approved' : 'pending_validator_dfc',
                'approved_at' => $isValidator ? now()->toDateString() : null,
                'approved_by' => $isValidator ? Auth::id() : null,
                'bank_id' => $data['bank_id'] ?? null,
                'financing_duration_months' => $data['financing_duration_months']
                    ?? ($mode === 'credit_bail' ? $this->prm->creditBailStandardMonths() : null),
                'tag' => $mode === 'credit_bail' ? 'gage' : 'fonds_propre',
                'derogation_motif' => $data['derogation_motif'] ?? null,
                'derogation_validated_by' => !empty($data['derogation_motif']) ? Auth::id() : null,
                'derogation_validated_at' => !empty($data['derogation_motif']) ? now() : null,
                'created_by' => Auth::id(),
            ]);

            // RG-F06-03/04 : pose le tag sur chaque ProgramLine
            $tag = $mode === 'credit_bail' ? VehicleTagService::TAG_PLEDGE : VehicleTagService::TAG_OWN_FUNDS;
            foreach ($order->lines()->with('programLine')->get() as $orderLine) {
                if ($orderLine->programLine) {
                    $this->tagService->addTag($orderLine->programLine, $tag, 'F06 financement créé');
                }
            }

            // BPMN notif : mode financement communiqué → Gestionnaire DLA
            $this->notifyDlaModeCommunicated($financing);

            return $financing;
        });
    }

    /**
     * BPMN : Validateur DFC approuve le mode de financement.
     */
    public function approve(Financing $financing): Financing
    {
        if ($financing->approval_status !== 'pending_validator_dfc') {
            throw new RuntimeException('Le financement n\'est pas en attente d\'approbation.');
        }
        $financing->update([
            'approval_status' => 'approved',
            'approved_at' => now()->toDateString(),
            'approved_by' => Auth::id(),
        ]);
        $this->notifyDlaModeCommunicated($financing->fresh(), 'approved');
        return $financing->fresh();
    }

    public function reject(Financing $financing, string $reason): Financing
    {
        if ($financing->approval_status !== 'pending_validator_dfc') {
            throw new RuntimeException('Le financement n\'est pas en attente d\'approbation.');
        }
        $financing->update([
            'approval_status' => 'rejected',
            'rejection_reason' => $reason,
            'approved_by' => Auth::id(),
            'approved_at' => now()->toDateString(),
        ]);
        return $financing->fresh();
    }

    /**
     * BPMN étape 3 : Gestionnaire DLA transmet le dossier fonds propres à DL/Achats.
     * Notification DL/Achats.
     */
    public function transmitFundsOwnDossier(Financing $financing): Financing
    {
        if ($financing->mode !== 'funds_own') {
            throw new RuntimeException('Transmission dossier réservée aux fonds propres.');
        }
        if ($financing->approval_status !== 'approved') {
            throw new RuntimeException('Le mode doit être approuvé par le Validateur DFC avant transmission.');
        }
        $financing->update([
            'dossier_transmitted_at' => now()->toDateString(),
            'dossier_transmitted_by' => Auth::id(),
        ]);
        $this->notifyDlAchats($financing->fresh());
        return $financing->fresh();
    }

    public function updateFundsOwn(Financing $financing, array $data): void
    {
        if ($financing->mode !== 'funds_own') {
            throw new RuntimeException('Financement non fonds propres.');
        }

        // CT-F06-02 : unicité réf J@DE (en plus de l'index unique DB qui est la défense ultime)
        if (!empty($data['jade_order_reference'])) {
            $exists = Financing::where('jade_order_reference', $data['jade_order_reference'])
                ->where('id', '!=', $financing->id)
                ->exists();
            if ($exists) {
                throw new RuntimeException('CT-F06-02 : la référence J@DE "' . $data['jade_order_reference'] . '" est déjà utilisée sur un autre financement.');
            }
        }

        $financing->update([
            'jade_order_reference' => $data['jade_order_reference'] ?? $financing->jade_order_reference,
            'pro_forma_invoice_path' => $data['pro_forma_invoice_path'] ?? $financing->pro_forma_invoice_path,
        ]);
    }

    /**
     * Mise à jour crédit-bail (jalons BPMN).
     *
     * CT-F06-01 : refuse bank_mail_sent_date si bank_id est null.
     */
    public function updateCreditBail(Financing $financing, array $data): void
    {
        if ($financing->mode !== 'credit_bail') {
            throw new RuntimeException('Financement non crédit-bail.');
        }

        // CT-F06-01 : banque obligatoire avant l'envoi du mail
        if (!empty($data['bank_mail_sent_date']) && empty($financing->bank_id)) {
            throw new RuntimeException('CT-F06-01 : attribuez d\'abord une banque avant d\'enregistrer l\'envoi du mail de commande.');
        }

        $fields = [
            'bank_mail_sent_date', 'contract_received_date',
            'contract_signed_sodeci_date', 'contract_signed_bank_date',
            'contract_path', 'contract_number',
            'financing_bond_number', 'financing_bond_date',
            'financing_duration_months', 'withdrawal_start_date',
            'withdrawal_amount',
        ];
        $update = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $update[$f] = $data[$f];
            }
        }
        $financing->update($update);
    }

    /**
     * RG-F06-05 : date théorique de fin de financement.
     */
    public function theoreticalEndDate(Financing $financing): ?CarbonImmutable
    {
        if (!$financing->withdrawal_start_date || !$financing->financing_duration_months) {
            return null;
        }
        return CarbonImmutable::parse($financing->withdrawal_start_date)
            ->addMonths((int) $financing->financing_duration_months);
    }

    /**
     * CT-F06-03 : bon J@DE (fonds propres) ou bon financement (crédit-bail) + contrat signé.
     * Utilisé par F14 (clôture incorporation) pour bloquer la clôture.
     */
    public function isReadyForClosure(Financing $financing): bool
    {
        if ($financing->approval_status !== 'approved') return false;

        if ($financing->mode === 'funds_own') {
            return !empty($financing->jade_order_reference)
                && !empty($financing->pro_forma_invoice_path);
        }
        // credit_bail
        return !empty($financing->financing_bond_number)
            && !empty($financing->contract_path)
            && !empty($financing->contract_signed_sodeci_date)
            && !empty($financing->contract_signed_bank_date);
    }

    public function expiringSoon(): \Illuminate\Database\Eloquent\Builder
    {
        $alertDays = $this->prm->financingEndAlertDays();
        $cutoff = now()->addDays($alertDays);
        return Financing::query()
            ->whereNotNull('withdrawal_start_date')
            ->whereNotNull('financing_duration_months')
            ->whereRaw("DATE_ADD(withdrawal_start_date, INTERVAL financing_duration_months MONTH) <= ?", [$cutoff]);
    }

    // ------------------------------------------------------------------
    // NOTIFICATIONS CDC
    // ------------------------------------------------------------------

    protected function notifyDlaModeCommunicated(Financing $financing, string $event = 'created'): void
    {
        $dlaIds = User::role(['agent_dla', 'validateur_dla'])->pluck('id')->all();
        $label = $event === 'approved' ? 'Mode financement approuvé' : 'Mode financement communiqué';
        $modeLabel = $financing->mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres';
        $this->writeNotifications($dlaIds, 'financing.mode_communicated', $label,
            "Commande {$financing->order?->order_number} : mode {$modeLabel}.",
            ['financing_id' => $financing->id, 'order_id' => $financing->order_id, 'mode' => $financing->mode]);
    }

    protected function notifyDlAchats(Financing $financing): void
    {
        $ids = User::role(['agent_dl_achats', 'validateur_dl_achats'])->pluck('id')->all();
        $this->writeNotifications($ids, 'financing.dossier_transmitted', 'Dossier fonds propres transmis',
            "La DLA transmet la lettre et la pro forma pour création du bon de commande J@DE (commande {$financing->order?->order_number}).",
            ['financing_id' => $financing->id, 'order_id' => $financing->order_id]);
    }

    /**
     * @param string[] $userIds
     * @param array<string,mixed> $data
     */
    protected function writeNotifications(array $userIds, string $type, string $title, string $message, array $data): void
    {
        $now = now();
        $rows = [];
        foreach (array_unique($userIds) as $uid) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'user_id' => $uid,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => json_encode($data),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if ($rows) {
            DB::table('notifications')->insert($rows);
        }
    }
}
