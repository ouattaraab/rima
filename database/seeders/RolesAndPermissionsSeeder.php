<?php

namespace Database\Seeders;

use App\Domain\User\Models\Permission;
use App\Domain\User\Models\Role;
use App\Domain\User\Models\User;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // =====================================================
        // 1. CREATE ALL PERMISSIONS (grouped by domain)
        // =====================================================
        $permissions = [
            // --- Referentiel ---
            'referentiel.view',
            'referentiel.create',
            'referentiel.update',
            'referentiel.delete',
            'referentiel.import',

            // --- Vehicle ---
            'vehicle.view',
            'vehicle.create',
            'vehicle.update',
            'vehicle.delete',
            'vehicle.sync',
            'vehicle.validate',
            'vehicle.reject',
            'vehicle.export',

            // --- Financial ---
            'financial.view',
            'financial.update_dbcg',
            'financial.update_dfc',

            // --- Media ---
            'media.view',
            'media.upload',
            'media.delete',

            // --- OCR ---
            'ocr.use',

            // --- Dashboard ---
            'dashboard.view',
            'dashboard.export',

            // --- Admin ---
            'admin.users.view',
            'admin.users.create',
            'admin.users.update',
            'admin.audit.view',

            // --- Notification ---
            'notification.view',
            'notification.create',

            // --- Report ---
            'report.view',
            'report.export',

            // =====================================================
            // FUTURE MODULES (permissions pre-created for readiness)
            // =====================================================

            // --- Carburant ---
            'carburant.view',
            'carburant.create',
            'carburant.update',
            'carburant.validate',
            'carburant.import',

            // --- Maintenance ---
            'maintenance.view',
            'maintenance.create',
            'maintenance.update',
            'maintenance.close',

            // --- Conformite ---
            'conformite.view',
            'conformite.create',
            'conformite.update',
            'conformite.alert',

            // --- Assurances ---
            'assurances.view',
            'assurances.create',
            'assurances.update',
            'assurances.claim',

            // --- Contrats ---
            'contrats.view',
            'contrats.create',
            'contrats.update',

            // --- TCO ---
            'tco.view',
            'tco.export',

            // --- Geolocalisation ---
            'geo.view',
            'geo.track',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        // =====================================================
        // 2. CREATE ROLES AND ASSIGN PERMISSIONS
        // =====================================================

        // --- admin_sodeci : FULL ACCESS ---
        $adminSodeci = Role::firstOrCreate(['name' => 'admin_sodeci', 'guard_name' => 'web']);
        $adminSodeci->syncPermissions([
            // Referentiel
            'referentiel.view', 'referentiel.create', 'referentiel.update', 'referentiel.delete', 'referentiel.import',
            // Vehicle
            'vehicle.view', 'vehicle.create', 'vehicle.update', 'vehicle.delete', 'vehicle.sync',
            'vehicle.validate', 'vehicle.reject', 'vehicle.export',
            // Financial
            'financial.view', 'financial.update_dbcg', 'financial.update_dfc',
            // Media
            'media.view', 'media.upload', 'media.delete',
            // OCR
            'ocr.use',
            // Dashboard
            'dashboard.view', 'dashboard.export',
            // Admin
            'admin.users.view', 'admin.users.create', 'admin.users.update', 'admin.audit.view',
            // Notification
            'notification.view', 'notification.create',
            // Report
            'report.view', 'report.export',
            // Future modules (admin has full access to everything)
            'carburant.view', 'carburant.create', 'carburant.update', 'carburant.validate', 'carburant.import',
            'maintenance.view', 'maintenance.create', 'maintenance.update', 'maintenance.close',
            'conformite.view', 'conformite.create', 'conformite.update', 'conformite.alert',
            'assurances.view', 'assurances.create', 'assurances.update', 'assurances.claim',
            'contrats.view', 'contrats.create', 'contrats.update',
            'tco.view', 'tco.export',
            'geo.view', 'geo.track',
        ]);

        // --- supervisor_sodeci ---
        $supervisorSodeci = Role::firstOrCreate(['name' => 'supervisor_sodeci', 'guard_name' => 'web']);
        $supervisorSodeci->syncPermissions([
            'referentiel.view',
            'vehicle.view', 'vehicle.validate', 'vehicle.reject', 'vehicle.export',
            'media.view',
            'dashboard.view', 'dashboard.export',
            'notification.view',
            'report.view', 'report.export',
            // Future modules (read access + some management)
            'carburant.view', 'carburant.validate',
            'maintenance.view',
            'conformite.view', 'conformite.alert',
            'assurances.view',
            'contrats.view',
            'tco.view', 'tco.export',
            'geo.view',
        ]);

        // --- supervisor_cidec ---
        $supervisorCidec = Role::firstOrCreate(['name' => 'supervisor_cidec', 'guard_name' => 'web']);
        $supervisorCidec->syncPermissions([
            'referentiel.view',
            'vehicle.view',
            'media.view',
            'dashboard.view',
            'notification.view',
        ]);

        // --- agent_cidec ---
        $agentCidec = Role::firstOrCreate(['name' => 'agent_cidec', 'guard_name' => 'web']);
        $agentCidec->syncPermissions([
            'referentiel.view',
            'vehicle.view', 'vehicle.create', 'vehicle.update', 'vehicle.delete', 'vehicle.sync',
            'media.view', 'media.upload', 'media.delete',
            'ocr.use',
            'notification.view',
        ]);

        // --- finance_dbcg ---
        $financeDbcg = Role::firstOrCreate(['name' => 'finance_dbcg', 'guard_name' => 'web']);
        $financeDbcg->syncPermissions([
            'referentiel.view',
            'vehicle.view',
            'financial.view', 'financial.update_dbcg',
            'media.view',
            'notification.view',
        ]);

        // --- finance_dfc ---
        $financeDfc = Role::firstOrCreate(['name' => 'finance_dfc', 'guard_name' => 'web']);
        $financeDfc->syncPermissions([
            'referentiel.view',
            'vehicle.view',
            'financial.view', 'financial.update_dfc',
            'media.view',
            'notification.view',
        ]);

        // --- validateur_sodeci ---
        $validateurSodeci = Role::firstOrCreate(['name' => 'validateur_sodeci', 'guard_name' => 'web']);
        $validateurSodeci->syncPermissions([
            'referentiel.view',
            'vehicle.view', 'vehicle.validate', 'vehicle.reject',
            'media.view',
            'notification.view',
        ]);

        // =====================================================
        // 3. ASSIGN ROLES TO EXISTING USERS
        // =====================================================
        User::whereNotNull('role')->get()->each(function (User $user) {
            if ($user->role && Role::where('name', $user->role)->where('guard_name', 'web')->exists()) {
                $user->syncRoles([$user->role]);
            }
        });

        $this->command->info('Roles and permissions seeded successfully.');
        $this->command->info('  - ' . Permission::count() . ' permissions created');
        $this->command->info('  - ' . Role::count() . ' roles created');
        $this->command->info('  - ' . User::whereNotNull('role')->count() . ' users assigned roles');
    }
}
