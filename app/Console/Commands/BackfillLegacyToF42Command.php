<?php

namespace App\Console\Commands;

use App\Domain\Referential\Concerns\SyncsToF42;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Phase B / Phase 1 - backfill initial.
 * Reprend toutes les lignes des tables legacy qui implementent SyncsToF42
 * et cree les ReferentialValue F42 correspondantes.
 * Idempotent : peut etre relance autant de fois que necessaire.
 *
 * Usage :
 *   php artisan referential:backfill-f42 --dry-run
 *   php artisan referential:backfill-f42
 *   php artisan referential:backfill-f42 --only=Color
 */
class BackfillLegacyToF42Command extends Command
{
    protected $signature = 'referential:backfill-f42
        {--dry-run : N\'ecrit rien, affiche seulement ce qui serait fait}
        {--only= : Limite a un modele (Transmission|Color|ContractType|...)}';

    protected $description = 'Backfill initial des referentiels legacy vers F42 (Phase B).';

    /**
     * Ordre important : les parents d'abord (Brand avant VehicleModel,
     * Direction avant Structure, VehicleType avant VehicleCategory).
     */
    private const MODELS = [
        // LOW
        \App\Domain\Referential\Models\Transmission::class,
        \App\Domain\Referential\Models\Color::class,
        \App\Domain\Referential\Models\ContractType::class,
        // Simples
        \App\Domain\Referential\Models\VehicleType::class,
        \App\Domain\Referential\Models\VehicleStatus::class,
        \App\Domain\Referential\Models\FuelType::class,
        \App\Domain\Referential\Models\Bank::class,
        \App\Domain\Referential\Models\InsuranceCompany::class,
        // Avec hierarchie - enfants apres parents
        \App\Domain\Referential\Models\VehicleCategory::class,  // depend de vehicle_type (champ string, pas de FK)
        \App\Domain\Referential\Models\Direction::class,
        \App\Domain\Referential\Models\Structure::class,        // depend de Direction
        \App\Domain\Referential\Models\Brand::class,
        \App\Domain\Referential\Models\VehicleModel::class,     // depend de Brand
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $only = $this->option('only');
        $total = 0;
        $skipped = 0;

        foreach (self::MODELS as $class) {
            $short = class_basename($class);
            if ($only && $only !== $short) {
                continue;
            }

            $this->line("<fg=cyan>-- {$short} --</>");
            $models = $class::all();
            $this->line("  {$models->count()} ligne(s) a synchroniser.");

            foreach ($models as $model) {
                if (!$model instanceof SyncsToF42) {
                    $skipped++;
                    continue;
                }

                $ref = $model->f42ReferentialCode();
                $code = $model->f42ValueCode();
                $label = $model->f42Label();

                if ($dryRun) {
                    $this->line("  [DRY] {$ref}/{$code} <- {$label}");
                    $total++;
                    continue;
                }

                // Touche sans rien changer -> l'Observer fait le sync.
                $model->touch();
                $this->line("  <fg=green>OK</> {$ref}/{$code} <- {$label}");
                $total++;
            }
        }

        $mode = $dryRun ? '<fg=yellow>[DRY-RUN]</> ' : '';
        $this->newLine();
        $this->info("{$mode}Backfill termine : {$total} valeur(s), {$skipped} ignoree(s).");

        return self::SUCCESS;
    }
}
