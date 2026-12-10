<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase A F02 - Lot 9 : Aligne les statuts vehicule sur le CDC Phase 2.
 *
 * - Convertit la colonne vehicles.status ENUM -> VARCHAR(20) (plus flexible,
 *   rappel memory : MySQL enum difficile a modifier apres creation).
 * - Data migration : Reforme -> Sorti, Cede -> Sorti.
 * - Statuts autorises CDC : En service, En reparation, En sortie, Sorti, Annule.
 *   La contrainte est assuree a la fois par la validation Form Request et
 *   par un hook applicatif dans App\Domain\Vehicle\Models\Vehicle::booted().
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Convertit ENUM -> VARCHAR(20) de maniere safe (MySQL).
        //    Utilise raw SQL car doctrine/dbal manipule mal les ENUM.
        if (Schema::hasTable('vehicles')) {
            DB::statement("ALTER TABLE `vehicles` MODIFY COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'En service'");

            // 2. Data migration : alignement sur le CDC.
            DB::table('vehicles')->where('status', 'Reforme')->update(['status' => 'Sorti']);
            DB::table('vehicles')->where('status', 'Cede')->update(['status' => 'Sorti']);
        }

        // 3. Table form_options : met a jour les options correspondantes.
        if (Schema::hasTable('form_options')) {
            // Supprime les anciennes options Reforme / Cede si elles existent
            DB::table('form_options')
                ->where('type', 'status')
                ->whereIn('value', ['Reforme', 'Cede'])
                ->delete();

            // Ajoute les nouveaux statuts CDC si absents
            $existing = DB::table('form_options')
                ->where('type', 'status')
                ->pluck('value')
                ->toArray();

            $toAdd = [
                ['value' => 'En sortie', 'sort_order' => 3],
                ['value' => 'Sorti',     'sort_order' => 4],
                ['value' => 'Annule',    'sort_order' => 5],
            ];
            foreach ($toAdd as $row) {
                if (!in_array($row['value'], $existing, true)) {
                    DB::table('form_options')->insert([
                        'id'         => (string) \Illuminate\Support\Str::uuid(),
                        'type'       => 'status',
                        'value'      => $row['value'],
                        'sort_order' => $row['sort_order'],
                        'is_active'  => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // 4. Table vehicle_statuses (seeder VehicleStatusSeeder) : met a jour les noms.
        if (Schema::hasTable('vehicle_statuses')) {
            if (Schema::hasColumn('vehicle_statuses', 'name')) {
                $names = DB::table('vehicle_statuses')->pluck('name')->toArray();

                // Reforme -> Sorti (ou delete si Sorti existe deja, pour respecter l'unicite)
                if (in_array('Reforme', $names, true)) {
                    if (in_array('Sorti', $names, true)) {
                        DB::table('vehicle_statuses')->where('name', 'Reforme')->delete();
                    } else {
                        DB::table('vehicle_statuses')->where('name', 'Reforme')->update(['name' => 'Sorti']);
                        $names[] = 'Sorti';
                    }
                }
                // Cede -> Sorti
                if (in_array('Cede', $names, true)) {
                    if (in_array('Sorti', $names, true)) {
                        DB::table('vehicle_statuses')->where('name', 'Cede')->delete();
                    } else {
                        DB::table('vehicle_statuses')->where('name', 'Cede')->update(['name' => 'Sorti']);
                        $names[] = 'Sorti';
                    }
                }

                $names = DB::table('vehicle_statuses')->pluck('name')->toArray();
                foreach (['En sortie', 'Annule'] as $name) {
                    if (!in_array($name, $names, true)) {
                        DB::table('vehicle_statuses')->insert([
                            'id'         => (string) \Illuminate\Support\Str::uuid(),
                            'name'       => $name,
                            'is_active'  => 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Pas de rollback destructif ; on remet simplement la colonne en ENUM
        // avec les 4 valeurs historiques et on perd les nouveaux statuts.
        if (Schema::hasTable('vehicles')) {
            DB::table('vehicles')->where('status', 'En sortie')->update(['status' => 'En service']);
            DB::table('vehicles')->where('status', 'Sorti')->update(['status' => 'Reforme']);
            DB::table('vehicles')->where('status', 'Annule')->update(['status' => 'Reforme']);

            DB::statement("ALTER TABLE `vehicles` MODIFY COLUMN `status` ENUM('En service','En reparation','Reforme','Cede') NOT NULL");
        }
    }
};
