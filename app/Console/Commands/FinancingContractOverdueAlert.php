<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Models\Financing;
use App\Domain\User\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * F06 — Alerte CDC « Contrat non signé / bon de financement absent ».
 *
 * Deux alertes consolidées :
 *   A) Crédit-bail : contract_received_date > 7 jours mais contract_signed_sodeci_date vide.
 *   B) Crédit-bail : contract_signed_bank_date posé mais financing_bond_number vide depuis > 7 jours.
 *
 * Destinataires : DFC + DLA (CDC §Notifications et alertes F06).
 * Déduplication 24h.
 */
class FinancingContractOverdueAlert extends Command
{
    protected $signature = 'financing:contract-overdue-alert {--dry-run} {--days=7}';
    protected $description = "F06 — alerte contrat crédit-bail en retard de signature ou bon financement manquant.";

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days)->toDateString();

        // A) Contrat reçu depuis X jours mais non signé SODECI
        $unsigned = Financing::where('mode', 'credit_bail')
            ->where('approval_status', 'approved')
            ->whereNotNull('contract_received_date')
            ->whereNull('contract_signed_sodeci_date')
            ->whereDate('contract_received_date', '<=', $cutoff)
            ->with('order')
            ->get();

        // B) Contrat signé banque mais pas encore de bon de financement
        $missingBond = Financing::where('mode', 'credit_bail')
            ->where('approval_status', 'approved')
            ->whereNotNull('contract_signed_bank_date')
            ->whereNull('financing_bond_number')
            ->whereDate('contract_signed_bank_date', '<=', $cutoff)
            ->with('order')
            ->get();

        $this->info("Seuil {$days}j. Non signés : {$unsigned->count()} | Bon manquant : {$missingBond->count()}.");

        $recipients = User::role(['agent_dfc', 'validateur_dfc', 'agent_dla', 'validateur_dla'])->pluck('id')->all();
        if (empty($recipients)) {
            $this->warn('Aucun destinataire DFC/DLA trouvé.');
            return self::SUCCESS;
        }

        $now = now();
        $rows = [];
        $skipped = 0;

        foreach ($unsigned as $f) {
            if ($this->isDuplicate('financing.contract_unsigned', $f->id, $now)) { $skipped++; continue; }
            $daysLate = (int) $f->contract_received_date->diffInDays(now());
            $title = 'Contrat crédit-bail non signé';
            $msg = "Commande {$f->order?->order_number} : contrat reçu depuis {$daysLate} jours sans signature SODECI.";
            $data = ['financing_id' => $f->id, 'order_id' => $f->order_id, 'days_late' => $daysLate];
            foreach ($recipients as $uid) {
                $rows[] = $this->row($uid, 'financing.contract_unsigned', $title, $msg, $data, $now);
            }
        }

        foreach ($missingBond as $f) {
            if ($this->isDuplicate('financing.bond_missing', $f->id, $now)) { $skipped++; continue; }
            $daysLate = (int) $f->contract_signed_bank_date->diffInDays(now());
            $title = 'Bon de financement manquant';
            $msg = "Commande {$f->order?->order_number} : contrat signé banque depuis {$daysLate} jours, bon de financement non encore émis.";
            $data = ['financing_id' => $f->id, 'order_id' => $f->order_id, 'days_late' => $daysLate];
            foreach ($recipients as $uid) {
                $rows[] = $this->row($uid, 'financing.bond_missing', $title, $msg, $data, $now);
            }
        }

        if ($this->option('dry-run')) {
            $this->warn("[DRY] " . count($rows) . " notifs prêtes, {$skipped} dédoublonnées.");
            return self::SUCCESS;
        }

        if ($rows) {
            DB::table('notifications')->insert($rows);
        }
        $this->info("Notifs insérées : " . count($rows) . " (dédoublonnées : {$skipped}).");
        return self::SUCCESS;
    }

    protected function isDuplicate(string $type, string $financingId, \Carbon\Carbon $now): bool
    {
        return DB::table('notifications')
            ->where('type', $type)
            ->where('data', 'like', '%"financing_id":"' . $financingId . '"%')
            ->where('created_at', '>=', $now->copy()->subDay())
            ->exists();
    }

    protected function row(string $uid, string $type, string $title, string $msg, array $data, \Carbon\Carbon $now): array
    {
        return [
            'id' => (string) Str::uuid(),
            'user_id' => $uid,
            'type' => $type,
            'title' => $title,
            'message' => $msg,
            'data' => json_encode($data),
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
