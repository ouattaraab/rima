<?php

namespace Database\Seeders\Phase2;

use Illuminate\Database\Seeder;

/**
 * Orchestrateur des seeders Phase 2.
 * Appele par DatabaseSeeder ou directement :
 *   php artisan db:seed --class=Database\\Seeders\\Phase2\\Phase2Seeder
 */
class Phase2Seeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('=== Seeders Phase 2 - demarrage ===');
        $this->call([
            ReferentialCatalogSeeder::class,
            ReferentialValuesSeeder::class,
            // Lot 1 F02 : matrice composite direction x contract_type pour PRM-02
            F02RenewalPrmSeeder::class,
            PermissionsPhase2Seeder::class,
        ]);
        $this->command?->info('=== Seeders Phase 2 - termine ===');
    }
}
