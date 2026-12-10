<?php

namespace Database\Seeders;

use App\Domain\Referential\Models\VehicleStatus;
use Illuminate\Database\Seeder;

class VehicleStatusSeeder extends Seeder
{
    public function run(): void
    {
        // Lot 9 F02 : statuts CDC Phase 2
        foreach (['En service', 'En reparation', 'En sortie', 'Sorti', 'Annule'] as $name) {
            VehicleStatus::updateOrCreate(['name' => $name]);
        }
    }
}
