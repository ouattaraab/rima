<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\OrderLine;
use App\Domain\Incorporation\Models\OrderVersion;
use App\Domain\Incorporation\Models\Sourcing;
use App\Domain\User\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * F05 — Service métier de la lettre de commande, aligné CDC PRIMA Phase 2.
 *
 * Règles de gestion :
 *   RG-F05-01  1 lettre = 1 concessionnaire + lignes validées DCGFL uniquement
 *   RG-F05-02  Word + PDF numérotés et versionnés (délégué à OrderVersionService)
 *   RG-F05-03  Mode financement connu avant commande ; si crédit-bail, F06 validé requis
 *   RG-F05-04  Statut "Commandé" après enregistrement version signée + date envoi
 *   RG-F05-05  Modification après envoi → version modificatrice conservée
 *   RG-F05-06  Une ligne = une seule lettre active
 *   RG-F05-07  Reprise code équipement + caractéristiques F41 en vigueur (snapshot)
 *   RG-F05-08  Accusé réception obligatoire en pièce justificative
 *
 * Contrôles :
 *   CT-F05-01  Ligne non validée / déjà commandée : BLOQUANT à la génération
 *   CT-F05-02  Quantité commandée > quantité validée F04 : BLOQUANT
 *   CT-F05-03  Version signée non jointe : BLOQUE passage à "Commandé"
 *   CT-F05-04  Accusé de réception absent après PRM-19 jours : ALERTE DLA
 *   CT-F05-05  Date livraison annoncée dépassée : ALERTE DLA+DBCG+DCGFL+DFC
 *
 * BPMN tripartite : draft → pending_dcgfl_signature → sent → ack_received → delivered.
 */
class OrderService
{
    public function __construct(
        protected OrderNumberGenerator $numberGenerator,
        protected PrmResolver $prm,
    ) {
    }

    /**
     * Crée une commande en brouillon (RG-F05-01, RG-F05-03, RG-F05-06, CT-F05-01, CT-F05-02).
     *
     * @param array{dealer_id:string,financing_mode:string,expected_delivery_date?:string,delivery_terms?:string} $data
     * @param string[] $sourcingIds Sourcings validés à inclure (tous du même dealer)
     */
    public function create(array $data, array $sourcingIds): Order
    {
        if (empty($sourcingIds)) {
            throw new InvalidArgumentException('Au moins un sourcing est requis (RG-F05-01).');
        }

        $sourcings = Sourcing::with('programLine')
            ->whereIn('id', $sourcingIds)
            ->get();

        if ($sourcings->count() !== count($sourcingIds)) {
            throw new InvalidArgumentException('Certains sourcings sont introuvables.');
        }

        // CT-F05-01 : tous les sourcings doivent être validés
        $notValidated = $sourcings->where('status', '!=', 'validated');
        if ($notValidated->isNotEmpty()) {
            throw new RuntimeException('CT-F05-01 : tous les sourcings doivent être validés par la séance DLA-DCGFL-DBCG.');
        }

        // RG-F05-01 : tous les sourcings du même dealer
        $dealerIds = $sourcings->pluck('dealer_id')->unique()->filter();
        if ($dealerIds->count() !== 1 || $dealerIds->first() !== $data['dealer_id']) {
            throw new RuntimeException('RG-F05-01 : tous les sourcings doivent être du même concessionnaire.');
        }

        return DB::transaction(function () use ($data, $sourcings) {
            // RG-F05-06 : une program_line ne peut être que dans UNE commande active
            $programLineIds = $sourcings->pluck('program_line_id')->all();
            $alreadyOrdered = OrderLine::whereIn('program_line_id', $programLineIds)
                ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['cancelled']))
                ->exists();
            if ($alreadyOrdered) {
                throw new RuntimeException('RG-F05-06 : une ou plusieurs lignes de programme sont déjà dans une commande active.');
            }

            $order = Order::create([
                'order_number' => $this->numberGenerator->generate(),
                'dealer_id' => $data['dealer_id'],
                'financing_mode' => $data['financing_mode'],
                'current_version' => 1,
                'status' => 'draft',
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'delivery_terms' => $data['delivery_terms'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($sourcings as $sourcing) {
                // CT-F05-02 : la quantité ne peut dépasser validated_quantity (défaut quantity programmée).
                $maxQty = (int) ($sourcing->validated_quantity ?? $sourcing->programLine->quantity ?? 1);
                OrderLine::create([
                    'order_id' => $order->id,
                    'program_line_id' => $sourcing->program_line_id,
                    'model_code' => $sourcing->proposed_model_code,
                    'retained_price' => $sourcing->retained_price,
                    'quantity' => $maxQty,
                    'validated_quantity_at_order' => $maxQty,
                ]);
            }

            return $this->recomputeTotals($order->fresh('lines'));
        });
    }

    /**
     * Recalcule total_amount_ht et total_amount_ttc en appliquant la TVA de PRM-14.
     */
    public function recomputeTotals(Order $order): Order
    {
        $order->loadMissing('lines');
        $ht = 0.0;
        foreach ($order->lines as $line) {
            $ht += (float) $line->retained_price * max(1, (int) $line->quantity);
        }
        $tva = $this->prm->tvaPercent();
        $ttc = $ht * (1 + $tva / 100);

        $order->update([
            'total_amount_ht' => round($ht, 2),
            'total_amount_ttc' => round($ttc, 2),
        ]);

        return $order->fresh('lines');
    }

    /**
     * Retire une ligne d'une commande draft et recalcule les totaux.
     */
    public function removeLine(Order $order, OrderLine $line): Order
    {
        if ($order->status !== 'draft') {
            throw new RuntimeException('Impossible de modifier une commande non brouillon.');
        }
        if ($line->order_id !== $order->id) {
            throw new InvalidArgumentException('Ligne n\'appartient pas à cette commande.');
        }
        $line->delete();
        return $this->recomputeTotals($order->fresh('lines'));
    }

    /**
     * Ajoute des sourcings validés dans une commande draft (même dealer).
     *
     * @param string[] $sourcingIds
     */
    public function addSourcings(Order $order, array $sourcingIds): Order
    {
        if ($order->status !== 'draft') {
            throw new RuntimeException('Impossible de modifier une commande non brouillon.');
        }

        $sourcings = Sourcing::with('programLine')
            ->whereIn('id', $sourcingIds)
            ->get();

        $notValidated = $sourcings->where('status', '!=', 'validated');
        if ($notValidated->isNotEmpty()) {
            throw new RuntimeException('CT-F05-01 : tous les sourcings ajoutés doivent être validés.');
        }

        $dealerIds = $sourcings->pluck('dealer_id')->unique()->filter();
        if ($dealerIds->count() !== 1 || $dealerIds->first() !== $order->dealer_id) {
            throw new RuntimeException('RG-F05-01 : les sourcings ajoutés doivent être du même concessionnaire.');
        }

        return DB::transaction(function () use ($order, $sourcings) {
            foreach ($sourcings as $sourcing) {
                $exists = OrderLine::where('program_line_id', $sourcing->program_line_id)
                    ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['cancelled']))
                    ->exists();
                if ($exists) {
                    throw new RuntimeException('RG-F05-06 : la ligne est déjà dans une commande active.');
                }
                // CT-F05-02 : quantité plafonnée par la validated_quantity.
                $maxQty = (int) ($sourcing->validated_quantity ?? $sourcing->programLine->quantity ?? 1);
                OrderLine::create([
                    'order_id' => $order->id,
                    'program_line_id' => $sourcing->program_line_id,
                    'model_code' => $sourcing->proposed_model_code,
                    'retained_price' => $sourcing->retained_price,
                    'quantity' => $maxQty,
                    'validated_quantity_at_order' => $maxQty,
                ]);
            }
            return $this->recomputeTotals($order->fresh('lines'));
        });
    }

    /**
     * P1-8 BPMN DCGFL : la commande passe en pending_dcgfl_signature.
     * Notifie les signataires DCGFL.
     */
    public function submitToDcgfl(Order $order): Order
    {
        if ($order->status !== 'draft') {
            throw new RuntimeException('Seule une commande en brouillon peut être soumise au DCGFL.');
        }
        if ($order->lines()->count() === 0) {
            throw new RuntimeException('La commande doit contenir au moins une ligne.');
        }
        $order->update(['status' => 'pending_dcgfl_signature']);
        $this->notifyDcgflForSignature($order);
        return $order->fresh('lines');
    }

    /**
     * P1-8 BPMN DCGFL : le DCGFL signe la pro forma.
     * Retourne la commande en draft pour permettre l'envoi par le DLA.
     */
    public function dcgflSign(Order $order, ?string $signedAt = null): Order
    {
        if ($order->status !== 'pending_dcgfl_signature') {
            throw new RuntimeException('La commande n\'est pas en attente de signature DCGFL.');
        }
        $order->update([
            'status' => 'draft', // revient draft pour permettre markSent par DLA
            'dcgfl_signed_at' => $signedAt ?? now()->toDateString(),
            'dcgfl_signed_by' => Auth::id(),
        ]);
        $this->notifyDlaDcgflSigned($order);
        return $order->fresh('lines');
    }

    /**
     * Marque la commande comme envoyée (RG-F05-04 + CT-F05-03 + RG-F05-03).
     *
     * Bloquant :
     *   - CT-F05-03 : la version courante doit avoir un signed_version_path ;
     *   - RG-F05-04 : requis car "Commandé" = version signée + date envoi ;
     *   - P1-8 : la pro forma doit avoir été signée DCGFL (dcgfl_signed_at non null) ;
     *   - RG-F05-03 : si financing_mode = credit_bail, un Financing F06 validé doit exister.
     */
    public function markSent(Order $order, string $sentDate): Order
    {
        if ($order->status !== 'draft') {
            throw new RuntimeException('Seule une commande en brouillon peut être envoyée.');
        }
        if ($order->lines()->count() === 0) {
            throw new RuntimeException('La commande doit contenir au moins une ligne (CT-F05-01).');
        }

        // P1-8 BPMN : signature DCGFL requise avant envoi
        if (is_null($order->dcgfl_signed_at)) {
            throw new RuntimeException('BPMN DCGFL : la pro forma doit être signée par la DCGFL avant envoi (RG-F05-01).');
        }

        // CT-F05-03 + RG-F05-04 : version signée obligatoire
        $currentVersion = $order->versions()
            ->where('version_number', $order->current_version)
            ->first();
        if (!$currentVersion || empty($currentVersion->signed_version_path)) {
            throw new RuntimeException('CT-F05-03 : la version signée de la lettre de commande doit être jointe avant passage au statut "Commandé" (RG-F05-04).');
        }

        // RG-F05-03 : si crédit-bail, un Financing F06 approuvé par le Validateur DFC doit pointer la commande
        if ($order->financing_mode === 'credit_bail') {
            $financing = Financing::where('order_id', $order->id)->first();
            if (!$financing || ($financing->approval_status ?? null) !== 'approved') {
                throw new RuntimeException('RG-F05-03 : un financement F06 approuvé par le Validateur DFC est requis avant envoi d\'une commande en crédit-bail.');
            }
        }

        $order->update([
            'status' => 'sent',
            'sent_date' => $sentDate,
        ]);

        // Lignes de programme passent au statut "ordered"
        foreach ($order->lines as $line) {
            if ($line->programLine) {
                $line->programLine->update(['status' => 'ordered']);
            }
        }

        $this->notifyOrderSent($order);
        return $order->fresh('lines');
    }

    /**
     * Enregistre l'accusé de réception du concessionnaire (RG-F05-08).
     * Le contrôle de présence de la pièce est porté par AcknowledgeOrderRequest.
     */
    public function markAcknowledged(Order $order, string $ackDate): Order
    {
        if ($order->status !== 'sent') {
            throw new RuntimeException('Seule une commande envoyée peut être accusée.');
        }
        $order->update([
            'status' => 'ack_received',
            'ack_received_date' => $ackDate,
        ]);
        return $order->fresh();
    }

    public function cancel(Order $order, string $motif): Order
    {
        if (in_array($order->status, ['delivered', 'cancelled'], true)) {
            throw new RuntimeException('Impossible d\'annuler une commande livrée ou déjà annulée.');
        }
        $order->update(['status' => 'cancelled']);
        foreach ($order->lines as $line) {
            if ($line->programLine && $line->programLine->status === 'ordered') {
                $line->programLine->update(['status' => 'in_preparation']);
            }
        }
        return $order->fresh();
    }

    // ------------------------------------------------------------------
    // NOTIFICATIONS CDC (CT-F05-04, CT-F05-05, BPMN DCGFL)
    // ------------------------------------------------------------------

    /**
     * BPMN P1-8 : notifie les DCGFL (agent + validateur) qu'une commande attend leur signature.
     */
    protected function notifyDcgflForSignature(Order $order): void
    {
        $recipients = User::role(['agent_dcgfl', 'validateur_dcgfl'])->pluck('id')->all();
        $this->writeNotifications($recipients, 'order.pending_dcgfl', 'Signature DCGFL requise',
            "La commande {$order->order_number} attend la signature DCGFL de la facture pro forma.",
            ['order_id' => $order->id, 'order_number' => $order->order_number]);
    }

    /**
     * BPMN P1-8 : notifie le DLA que la DCGFL a signé la pro forma.
     */
    protected function notifyDlaDcgflSigned(Order $order): void
    {
        $dla = User::role(['agent_dla', 'validateur_dla'])->pluck('id')->all();
        $this->writeNotifications($dla, 'order.dcgfl_signed', 'Pro forma signée par la DCGFL',
            "La DCGFL a signé la pro forma de la commande {$order->order_number}. Vous pouvez joindre la version signée et envoyer la commande.",
            ['order_id' => $order->id, 'order_number' => $order->order_number]);
    }

    /**
     * Notification d'envoi à DFC + DCGFL + DBCG (information).
     */
    protected function notifyOrderSent(Order $order): void
    {
        $recipients = User::role([
            'agent_dfc', 'validateur_dfc',
            'agent_dcgfl', 'validateur_dcgfl',
            'agent_dbcg', 'validateur_dbcg',
        ])->pluck('id')->all();
        $this->writeNotifications($recipients, 'order.sent', 'Commande envoyée au concessionnaire',
            "La commande {$order->order_number} a été envoyée. Montant HT : " . number_format((float) $order->total_amount_ht, 0, ',', ' ') . ' FCFA.',
            ['order_id' => $order->id, 'order_number' => $order->order_number]);
    }

    /**
     * Helper : écrit dans la table `notifications` du schéma Phase 2.
     *
     * @param string[] $userIds
     * @param array<string,mixed> $data
     */
    protected function writeNotifications(array $userIds, string $type, string $title, string $message, array $data): void
    {
        $now = now();
        $rows = [];
        foreach (array_unique($userIds) as $uid) {
            $rows[] = [
                'id' => (string) \Illuminate\Support\Str::uuid(),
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
