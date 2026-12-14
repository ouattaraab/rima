<?php

namespace App\Providers;

use App\Domain\Referential\Observers\SyncsToF42Observer;
use Illuminate\Support\ServiceProvider;

/**
 * Phase B / Option B Phase 1 : accroche l'observer de sync F42
 * sur toutes les tables legacy qui implementent SyncsToF42.
 *
 * Ajouter un modele = ajouter sa classe ici + lui faire implementer SyncsToF42.
 * Pas d'autre changement.
 */
class LegacyReferentialSyncServiceProvider extends ServiceProvider
{
    /** Phase 1 complete : les 13 modeles legacy sont synchronises vers F42. */
    private const MODELS = [
        // LOW risk (pas de FK ni hierarchie)
        \App\Domain\Referential\Models\Transmission::class,
        \App\Domain\Referential\Models\Color::class,
        \App\Domain\Referential\Models\ContractType::class,
        // MEDIUM risk (valeurs stables, pas de hierarchie)
        \App\Domain\Referential\Models\VehicleType::class,
        \App\Domain\Referential\Models\VehicleStatus::class,
        \App\Domain\Referential\Models\FuelType::class,
        \App\Domain\Referential\Models\Bank::class,
        \App\Domain\Referential\Models\InsuranceCompany::class,
        // HIGH / CRITICAL (hierarchie et/ou FK)
        \App\Domain\Referential\Models\VehicleCategory::class,  // scope: vehicle_type
        \App\Domain\Referential\Models\Direction::class,        // code business stable
        \App\Domain\Referential\Models\Structure::class,        // scope: direction_code
        \App\Domain\Referential\Models\Brand::class,            // parent de VehicleModel
        \App\Domain\Referential\Models\VehicleModel::class,     // scope: brand_code
    ];

    public function boot(): void
    {
        foreach (self::MODELS as $class) {
            $class::observe(SyncsToF42Observer::class);
        }
    }
}
