<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * F02 - RG-F02-01 : recalcule theoretical_renewal_date pour tous les vehicules.
 *
 * Lot 5 F02 : point de depart (priorite) :
 *   1. commissioning_date (date de mise en service effective = date_mise_a_disposition CDC)
 *   2. provision_date (fallback V1.4 post-inventaire) si commissioning_date null
 *
 * Lot 1 F02 : duree theorique utilisee = PrmResolver::theoreticalUsageMonthsFor(
 *     $vehicle->user_direction, $vehicle->contract_type
 * )  (PRM-02 composite direction x type de contrat, RG-F02-01).
 *
 * Usage :
 *   php artisan renewal:update-dates
 *   php artisan renewal:update-dates --recompute  (force le recalcul meme si deja renseignee)
 *   php artisan renewal:update-dates --dry-run    (affiche ce qui serait fait, sans ecrire)
 */
class UpdateRenewalDates extends Command
{
    protected $signature = 'renewal:update-dates
        {--recompute : Recalcule meme pour les vehicules deja renseignes}
        {--dry-run : N\'applique pas les changements, affiche seulement}';

    protected $description = "F02 - Calcule la date theorique de renouvellement des vehicules (RG-F02-01)";

    public function handle(PrmResolver $prm): int
    {
        $this->info('Lot 1 F02 : duree theorique PRM-02 resolue par direction x type de contrat.');

        $query = Vehicle::query();
        if (!$this->option('recompute')) {
            $query->whereNull('theoretical_renewal_date');
        }

        $total = $query->count();
        if ($total === 0) {
            $this->info('Aucun vehicule a traiter.');
            return self::SUCCESS;
        }

        $this->info("{$total} vehicules a traiter.");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $computed = 0;
        $skipped = 0;
        $dryRun = (bool) $this->option('dry-run');

        $query->chunkById(200, function ($chunk) use ($prm, &$computed, &$skipped, $dryRun, $bar) {
            foreach ($chunk as $vehicle) {
                // Lot 5 F02 : commissioning_date prioritaire (date MAD effective), provision_date en fallback.
                $basis = $vehicle->commissioning_date ?? $vehicle->provision_date;

                if (!$basis) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                // Lot 1 F02 : PRM-02 composite direction x contract_type.
                $usageMonths = $prm->theoreticalUsageMonthsFor(
                    $vehicle->user_direction ?? $vehicle->structure_ci,
                    $vehicle->contract_type
                );

                $renewalDate = CarbonImmutable::parse($basis)->addMonths($usageMonths)->toDateString();

                if (!$dryRun) {
                    $vehicle->theoretical_renewal_date = $renewalDate;
                    $vehicle->saveQuietly();
                }

                $computed++;
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);

        $this->info("Calcules : {$computed}");
        if ($skipped > 0) {
            $this->warn("Non calcules (aucune date de base disponible) : {$skipped}");
        }
        if ($dryRun) {
            $this->comment('--dry-run : aucun changement enregistre.');
        }

        return self::SUCCESS;
    }
}
