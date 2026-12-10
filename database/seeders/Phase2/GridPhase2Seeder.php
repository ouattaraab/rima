<?php

namespace Database\Seeders\Phase2;

use App\Domain\VehicleGrid\Models\Grid;
use App\Domain\VehicleGrid\Models\GridModel;
use App\Domain\VehicleGrid\Models\GridModelVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * F41 - Grille des vehicules de demarrage (version 1.0 validee).
 * Idempotent : firstOrCreate sur Grid.version et GridModel.code.
 */
class GridPhase2Seeder extends Seeder
{
    public function run(): void
    {
        $grid = Grid::firstOrCreate(
            ['version' => '1.0'],
            [
                'status' => 'validated',
                'effective_from' => Carbon::parse('2026-01-01'),
                'validated_at' => now(),
                'notes' => 'Grille de demarrage F41 (seeder).',
            ]
        );

        if ($grid->status !== 'validated') {
            $grid->update(['status' => 'validated']);
        }

        $catalog = [
            [
                'code' => 'TOY-HILUX-DC-2.4D',
                'nature' => 'Vehicule',
                'category_code' => 'PICKUP',
                'usage' => 'Exploitation',
                'brand' => 'Toyota',
                'model' => 'Hilux',
                'version' => 'Double Cabine 2.4D',
                'reference_price' => 18500000,
                'price_date' => '2026-01-15',
                'warranty_duration_months' => 36,
                'warranty_km' => 100000,
                'delivery_lead_weeks' => 10,
                'status' => 'active',
            ],
            [
                'code' => 'NIS-PATROL-4.5-GR',
                'nature' => 'Vehicule',
                'category_code' => 'SUV',
                'usage' => 'Direction',
                'brand' => 'Nissan',
                'model' => 'Patrol',
                'version' => '4.5 GR',
                'reference_price' => 42000000,
                'price_date' => '2026-02-20',
                'warranty_duration_months' => 36,
                'warranty_km' => 100000,
                'delivery_lead_weeks' => 12,
                'status' => 'active',
            ],
            [
                'code' => 'TOY-COROLLA-SEDAN',
                'nature' => 'Vehicule',
                'category_code' => 'BERLINE',
                'usage' => 'Mission',
                'brand' => 'Toyota',
                'model' => 'Corolla',
                'version' => 'Sedan 1.6 Essence',
                'reference_price' => 14500000,
                'price_date' => '2026-03-10',
                'warranty_duration_months' => 36,
                'warranty_km' => 100000,
                'delivery_lead_weeks' => 8,
                'status' => 'active',
            ],
            [
                'code' => 'FOR-RANGER-DC-3.2',
                'nature' => 'Vehicule',
                'category_code' => 'PICKUP',
                'usage' => 'Exploitation',
                'brand' => 'Ford',
                'model' => 'Ranger',
                'version' => 'Double Cabine 3.2 Diesel',
                'reference_price' => 21000000,
                'price_date' => '2026-01-30',
                'warranty_duration_months' => 36,
                'warranty_km' => 100000,
                'delivery_lead_weeks' => 10,
                'status' => 'active',
            ],
            [
                'code' => 'YAM-DT125',
                'nature' => 'Moto',
                'category_code' => 'MOTO',
                'usage' => 'Exploitation',
                'brand' => 'Yamaha',
                'model' => 'DT125',
                'version' => '125cc',
                'reference_price' => 2500000,
                'price_date' => '2026-02-05',
                'warranty_duration_months' => 24,
                'warranty_km' => 20000,
                'delivery_lead_weeks' => 6,
                'status' => 'active',
            ],
        ];

        $created = 0;
        $existing = 0;
        foreach ($catalog as $row) {
            $model = GridModel::firstOrCreate(
                ['code' => $row['code']],
                array_merge($row, [
                    'grid_id' => $grid->id,
                    'activated_at' => now(),
                ])
            );
            if ($model->wasRecentlyCreated) {
                GridModelVersion::create([
                    'grid_model_id' => $model->id,
                    'version_data' => $model->toArray(),
                    'change_type' => 'create',
                    'motif' => 'Seeder initial.',
                    'changed_at' => now(),
                ]);
                $created++;
            } else {
                $existing++;
            }
        }

        $this->command?->info("Grille {$grid->version} : {$created} modeles crees, {$existing} deja presents.");
    }
}
