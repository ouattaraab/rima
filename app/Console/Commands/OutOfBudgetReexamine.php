<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Services\OutOfBudgetWorkflowService;
use Illuminate\Console\Command;

/**
 * RG-F03-09 : remet automatiquement les demandes reportees
 * en etat submitted a l'arrivee de reexamination_date.
 *
 * Usage : php artisan oob:reexamine [--dry-run]
 * A planifier dans Laravel Scheduler (quotidien, matinal).
 */
class OutOfBudgetReexamine extends Command
{
    protected $signature = 'oob:reexamine
        {--dry-run : Simule sans modifier la BDD}';

    protected $description = "Remet en etat 'submitted' les demandes hors budget reportees dont la date de reexamen est atteinte.";

    public function handle(OutOfBudgetWorkflowService $workflow): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $candidates = OutOfBudgetRequest::query()
            ->where('state', 'reported')
            ->whereNotNull('reexamination_date')
            ->whereDate('reexamination_date', '<=', now())
            ->get();

        if ($candidates->isEmpty()) {
            $this->info('Aucune demande a reexaminer.');
            return self::SUCCESS;
        }

        $this->info($candidates->count() . ' demande(s) a reexaminer' . ($dryRun ? ' (DRY-RUN)' : '') . '.');

        $count = 0;
        foreach ($candidates as $request) {
            $this->line("  - {$request->request_number} (date reexamen : {$request->reexamination_date->format('d/m/Y')})");
            if (!$dryRun && $workflow->reexamineIfDue($request)) {
                $count++;
            }
        }

        if (!$dryRun) {
            $this->info("$count demande(s) remise(s) en etat 'submitted'.");
        }

        return self::SUCCESS;
    }
}
