<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\User\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * CT-F03-06 : alerte quotidienne aux acteurs DBCG/DCGFL si une demande hors
 * budget est en etat 'submitted' ou 'complement_requested' depuis plus de N jours
 * sans decision.
 *
 * Usage : php artisan oob:decision-overdue-alert [--days=5] [--dry-run]
 */
class OutOfBudgetDecisionOverdueAlert extends Command
{
    protected $signature = 'oob:decision-overdue-alert
        {--days=5 : Delai en jours}
        {--dry-run : Simule sans ecrire de notifications}';

    protected $description = "Alerte DBCG + DCGFL des demandes hors budget sans decision depuis N jours (CT-F03-06).";

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: 5);
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);

        $candidates = OutOfBudgetRequest::query()
            ->whereIn('state', ['submitted', 'complement_requested'])
            ->where('updated_at', '<', $cutoff)
            ->get();

        if ($candidates->isEmpty()) {
            $this->info("Aucune demande en retard de decision (>{$days}j).");
            return self::SUCCESS;
        }

        $this->info($candidates->count() . " demande(s) en retard de decision (>{$days}j)" . ($dryRun ? ' (DRY-RUN)' : '') . '.');

        if ($dryRun) {
            foreach ($candidates as $r) {
                $this->line("  - {$r->request_number} (etat {$r->state}, maj le {$r->updated_at->format('d/m/Y H:i')})");
            }
            return self::SUCCESS;
        }

        // Destinataires : DBCG + DCGFL (RG-F03-04 / CT-F03-06).
        $recipients = User::role(['agent_dbcg', 'validateur_dbcg', 'validateur_dcgfl'])->get();
        if ($recipients->isEmpty()) {
            $this->warn('Aucun destinataire DBCG/DCGFL : notifications non envoyees.');
            return self::SUCCESS;
        }

        $sent = 0;
        foreach ($candidates as $request) {
            $this->line("  - {$request->request_number} (etat {$request->state})");
            try {
                $now = now();
                $title = "Decision en attente : {$request->request_number}";
                $body = "Aucune decision depuis {$days} jours. Veuillez traiter.";
                $rows = $recipients->map(fn ($u) => [
                    'id'         => (string) Str::uuid7(),
                    'user_id'    => $u->id,
                    'type'       => 'f03.decision_overdue',
                    'title'      => $title,
                    'message'    => $body,
                    'data'       => json_encode([
                        'request_id'     => $request->id,
                        'request_number' => $request->request_number,
                        'state'          => $request->state,
                        'days'           => $days,
                        'url'            => url("/f03/{$request->id}"),
                    ]),
                    'read_at'    => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
                DB::table('notifications')->insert($rows);
                $sent += count($rows);
            } catch (\Throwable $e) {
                Log::error('[oob:decision-overdue-alert] echec insertion notifications', [
                    'request_id' => $request->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        $this->info("{$sent} notification(s) envoyee(s).");
        return self::SUCCESS;
    }
}
