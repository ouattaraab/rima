<?php

use App\Domain\Auth\Controllers\Web\LoginController;
use App\Domain\Dashboard\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\IncorporationDashboardController;
use App\Domain\Vehicle\Controllers\Web\VehicleController;
use App\Domain\Referential\Controllers\Web\ReferentialController;
use App\Domain\User\Controllers\Web\UserController;
use App\Domain\Audit\Controllers\Web\AuditController;
use App\Domain\User\Controllers\Web\RoleController;
use App\Domain\Report\Controllers\Web\ReportController;
use App\Domain\Notification\Controllers\Web\NotificationController;
use App\Domain\Fuel\Controllers\Web\FuelController;
use App\Domain\Maintenance\Controllers\Web\MaintenanceController;
use App\Domain\Compliance\Controllers\Web\ComplianceController;
use Illuminate\Support\Facades\Route;

// ============ PUBLIC ============
Route::redirect('/', '/login');
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('audit');
Route::get('/privacy-policy', fn () => view('public.privacy-policy'))->name('privacy-policy');

// ============ AUTHENTIFIE ============
Route::middleware(['auth', 'audit'])->group(function () {

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // --- Dashboard ---
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // --- UI Kit (design system showcase) ---
    Route::view('/ui-kit', 'ui-kit.index')->name('ui-kit');

    // --- F16 Vue d'ensemble Incorporation (MVP1 KPIs) ---
    Route::middleware('permission:dashboard.view')->group(function () {
        Route::get('/incorporation', [IncorporationDashboardController::class, 'index'])
            ->name('incorporation.dashboard');
    });

    // --- Vehicules (tous les authentifies ayant vehicle.view) ---
    Route::middleware('permission:vehicle.view')->group(function () {
        Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/vehicles/export', [VehicleController::class, 'export'])->name('vehicles.export');
        Route::get('/vehicles/export-pdf', [VehicleController::class, 'exportPdf'])->name('vehicles.exportPdf');
        Route::get('/vehicles/motos/template', [VehicleController::class, 'motosTemplate'])->name('vehicles.motos.template');
        Route::post('/vehicles/motos/import', [VehicleController::class, 'importMotos'])->name('vehicles.motos.import');
        Route::get('/vehicles/autos/template', [VehicleController::class, 'autosTemplate'])->name('vehicles.autos.template');
        Route::post('/vehicles/autos/import', [VehicleController::class, 'importAutos'])->name('vehicles.autos.import');
        Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
        Route::get('/vehicles/{vehicle}/pdf', [VehicleController::class, 'downloadPdf'])->name('vehicles.downloadPdf');
    });

    // --- Validation/Rejet ---
    Route::middleware('permission:vehicle.validate')->group(function () {
        Route::post('/vehicles/{vehicle}/validate', [VehicleController::class, 'validateVehicle'])->name('vehicles.validate');
        Route::post('/vehicles/{vehicle}/reject', [VehicleController::class, 'reject'])->name('vehicles.reject');
    });

    // --- Financier : consultation ---
    Route::middleware('permission:financial.view')->group(function () {
        Route::get('/vehicles/{vehicle}/financial', [VehicleController::class, 'financial'])->name('vehicles.financial');
    });

    // --- Financier : modification ---
    Route::middleware('permission:financial.update_dfc|financial.update_dbcg')->group(function () {
        Route::put('/vehicles/{vehicle}/financial', [VehicleController::class, 'updateFinancial'])->name('vehicles.updateFinancial');
    });

    // --- Import DFC (Direction Financière et Comptable) ---
    Route::middleware('permission:financial.update_dfc')->group(function () {
        Route::get('/vehicles/dfc/template', [VehicleController::class, 'dfcTemplate'])->name('vehicles.dfc.template');
        Route::post('/vehicles/dfc/import', [VehicleController::class, 'importDfc'])->name('vehicles.dfc.import');
    });

    // --- Import DBCG (Direction Budget, Contrôle et Gestion) ---
    Route::middleware('permission:financial.update_dbcg')->group(function () {
        Route::get('/vehicles/dbcg/template', [VehicleController::class, 'dbcgTemplate'])->name('vehicles.dbcg.template');
        Route::post('/vehicles/dbcg/import', [VehicleController::class, 'importDbcg'])->name('vehicles.dbcg.import');
    });

    // --- Edition vehicule (admin) ---
    Route::middleware('permission:vehicle.update')->group(function () {
        Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
    });

    // --- Suppression logique (admin uniquement) ---
    Route::middleware('permission:vehicle.delete')->group(function () {
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
    });

    // --- Carburant ---
    Route::prefix('fuel')->name('fuel.')->group(function () {
        // Routes statiques AVANT le wildcard /{record}
        Route::middleware('permission:carburant.view')->group(function () {
            Route::get('/', [FuelController::class, 'index'])->name('index');
            Route::get('/export', [FuelController::class, 'export'])->name('export');
            Route::get('/stats', [FuelController::class, 'stats'])->name('stats');
            Route::get('/quotas', [FuelController::class, 'quotas'])->name('quotas');
        });

        Route::middleware('permission:carburant.create')->group(function () {
            Route::get('/create', [FuelController::class, 'create'])->name('create');
            Route::post('/', [FuelController::class, 'store'])->name('store');
            Route::post('/quotas', [FuelController::class, 'storeQuota'])->name('quotas.store');
        });

        Route::middleware('permission:carburant.import')->group(function () {
            Route::get('/import', [FuelController::class, 'importForm'])->name('import');
            Route::post('/import', [FuelController::class, 'processImport'])->name('import.process');
        });

        // Routes avec wildcard /{record} APRES les statiques
        Route::middleware('permission:carburant.view')->group(function () {
            Route::get('/{record}', [FuelController::class, 'show'])->name('show');
        });

        Route::middleware('permission:carburant.update')->group(function () {
            Route::get('/{record}/edit', [FuelController::class, 'edit'])->name('edit');
            Route::put('/{record}', [FuelController::class, 'update'])->name('update');
            Route::put('/quotas/{quota}', [FuelController::class, 'updateQuota'])->name('quotas.update');
        });

        Route::middleware('permission:carburant.create')->group(function () {
            Route::delete('/{record}', [FuelController::class, 'destroy'])->name('destroy');
            Route::delete('/quotas/{quota}', [FuelController::class, 'deleteQuota'])->name('quotas.destroy');
        });

        Route::middleware('permission:carburant.validate')->group(function () {
            Route::post('/{record}/validate', [FuelController::class, 'validateRecord'])->name('validate');
            Route::post('/{record}/reject', [FuelController::class, 'reject'])->name('reject');
        });
    });

    // --- Maintenance ---
    Route::prefix('maintenance')->name('maintenance.')->group(function () {
        // Static routes BEFORE wildcard
        Route::middleware('permission:maintenance.view')->group(function () {
            Route::get('/', [MaintenanceController::class, 'index'])->name('index');
            Route::get('/export', [MaintenanceController::class, 'export'])->name('export');
            Route::get('/stats', [MaintenanceController::class, 'stats'])->name('stats');
            Route::get('/garages', [MaintenanceController::class, 'garages'])->name('garages');
        });
        Route::middleware('permission:maintenance.create')->group(function () {
            Route::get('/create', [MaintenanceController::class, 'create'])->name('create');
            Route::post('/', [MaintenanceController::class, 'store'])->name('store');
            Route::post('/garages', [MaintenanceController::class, 'storeGarage'])->name('garages.store');
        });
        // Wildcard routes AFTER static
        Route::middleware('permission:maintenance.view')->group(function () {
            Route::get('/{order}', [MaintenanceController::class, 'show'])->name('show');
        });
        Route::middleware('permission:maintenance.update')->group(function () {
            Route::get('/{order}/edit', [MaintenanceController::class, 'edit'])->name('edit');
            Route::put('/{order}', [MaintenanceController::class, 'update'])->name('update');
            Route::post('/{order}/start', [MaintenanceController::class, 'startWork'])->name('start');
            Route::post('/{order}/cancel', [MaintenanceController::class, 'cancelOrder'])->name('cancel');
            Route::put('/garages/{garage}', [MaintenanceController::class, 'updateGarage'])->name('garages.update');
        });
        Route::middleware('permission:maintenance.close')->group(function () {
            Route::post('/{order}/complete', [MaintenanceController::class, 'completeOrder'])->name('complete');
        });
        Route::middleware('permission:maintenance.create')->group(function () {
            Route::delete('/{order}', [MaintenanceController::class, 'destroy'])->name('destroy');
        });
    });

    // --- Conformite ---
    Route::prefix('compliance')->name('compliance.')->group(function () {
        // Static routes BEFORE wildcard
        Route::middleware('permission:conformite.view')->group(function () {
            Route::get('/', [ComplianceController::class, 'dashboard'])->name('dashboard');
            Route::get('/alerts', [ComplianceController::class, 'alerts'])->name('alerts');
            Route::get('/violations', [ComplianceController::class, 'violations'])->name('violations');
            Route::get('/violations/export', [ComplianceController::class, 'exportViolations'])->name('violations.export');
            Route::get('/stats', [ComplianceController::class, 'stats'])->name('stats');
        });
        Route::middleware('permission:conformite.create')->group(function () {
            Route::get('/violations/create', [ComplianceController::class, 'createViolation'])->name('violations.create');
            Route::post('/violations', [ComplianceController::class, 'storeViolation'])->name('violations.store');
        });
        // Wildcard routes AFTER static
        Route::middleware('permission:conformite.view')->group(function () {
            Route::get('/violations/{violation}', [ComplianceController::class, 'showViolation'])->name('violations.show');
        });
        Route::middleware('permission:conformite.update')->group(function () {
            Route::get('/violations/{violation}/edit', [ComplianceController::class, 'editViolation'])->name('violations.edit');
            Route::put('/violations/{violation}', [ComplianceController::class, 'updateViolation'])->name('violations.update');
            Route::post('/alerts/{alert}/resolve', [ComplianceController::class, 'resolveAlert'])->name('alerts.resolve');
        });
        Route::middleware('permission:conformite.create')->group(function () {
            Route::delete('/violations/{violation}', [ComplianceController::class, 'deleteViolation'])->name('violations.destroy');
        });
    });

    // --- Referentiels ---
    Route::prefix('referentials')->name('referentials.')->group(function () {

        // Hub page
        Route::middleware('permission:referentiel.view')->group(function () {
            Route::get('/', [ReferentialController::class, 'index'])->name('index');
        });

        // Lecture
        Route::middleware('permission:referentiel.view')->group(function () {
            Route::get('/brands', [ReferentialController::class, 'brands'])->name('brands');
            Route::get('/brands/export', [ReferentialController::class, 'exportBrands'])->name('brands.export');
            Route::get('/models', [ReferentialController::class, 'models'])->name('models');
            Route::get('/models/export', [ReferentialController::class, 'exportModels'])->name('models.export');
            Route::get('/structures', [ReferentialController::class, 'structures'])->name('structures');
            Route::get('/structures/export', [ReferentialController::class, 'exportStructures'])->name('structures.export');
            Route::get('/insurances', [ReferentialController::class, 'insurances'])->name('insurances');
            Route::get('/insurances/export', [ReferentialController::class, 'exportInsurances'])->name('insurances.export');
            Route::get('/vehicle-types', [ReferentialController::class, 'vehicleTypes'])->name('vehicle-types');
            Route::get('/vehicle-categories', [ReferentialController::class, 'vehicleCategories'])->name('vehicle-categories');
            Route::get('/vehicle-categories/export', [ReferentialController::class, 'exportVehicleCategories'])->name('vehicle-categories.export');
            Route::get('/fuel-types', [ReferentialController::class, 'fuelTypes'])->name('fuel-types');
            Route::get('/transmissions', [ReferentialController::class, 'transmissionsList'])->name('transmissions');
            Route::get('/vehicle-statuses', [ReferentialController::class, 'vehicleStatuses'])->name('vehicle-statuses');
            Route::get('/contract-types', [ReferentialController::class, 'contractTypes'])->name('contract-types');
            Route::get('/colors', [ReferentialController::class, 'colorsList'])->name('colors');
            Route::get('/banks', [ReferentialController::class, 'banksList'])->name('banks');
        });

        // Creation
        Route::middleware('permission:referentiel.create')->group(function () {
            Route::post('/brands', [ReferentialController::class, 'storeBrand'])->name('brands.store');
            Route::post('/models', [ReferentialController::class, 'storeModel'])->name('models.store');
            Route::post('/structures', [ReferentialController::class, 'storeStructure'])->name('structures.store');
            Route::post('/insurances', [ReferentialController::class, 'storeInsurance'])->name('insurances.store');
            Route::post('/vehicle-types', [ReferentialController::class, 'storeVehicleType'])->name('vehicle-types.store');
            Route::post('/vehicle-categories', [ReferentialController::class, 'storeVehicleCategory'])->name('vehicle-categories.store');
            Route::post('/fuel-types', [ReferentialController::class, 'storeFuelType'])->name('fuel-types.store');
            Route::post('/transmissions', [ReferentialController::class, 'storeTransmission'])->name('transmissions.store');
            Route::post('/vehicle-statuses', [ReferentialController::class, 'storeVehicleStatus'])->name('vehicle-statuses.store');
            Route::post('/contract-types', [ReferentialController::class, 'storeContractType'])->name('contract-types.store');
            Route::post('/colors', [ReferentialController::class, 'storeColor'])->name('colors.store');
            Route::post('/banks', [ReferentialController::class, 'storeBank'])->name('banks.store');
        });

        // Modification
        Route::middleware('permission:referentiel.update')->group(function () {
            Route::put('/brands/{brand}', [ReferentialController::class, 'updateBrand'])->name('brands.update');
            Route::put('/models/{model}', [ReferentialController::class, 'updateModel'])->name('models.update');
            Route::put('/structures/{structure}', [ReferentialController::class, 'updateStructure'])->name('structures.update');
            Route::put('/insurances/{insurance}', [ReferentialController::class, 'updateInsurance'])->name('insurances.update');
            Route::put('/vehicle-types/{id}', [ReferentialController::class, 'updateVehicleType'])->name('vehicle-types.update');
            Route::put('/vehicle-categories/{id}', [ReferentialController::class, 'updateVehicleCategory'])->name('vehicle-categories.update');
            Route::put('/fuel-types/{id}', [ReferentialController::class, 'updateFuelType'])->name('fuel-types.update');
            Route::put('/transmissions/{id}', [ReferentialController::class, 'updateTransmission'])->name('transmissions.update');
            Route::put('/vehicle-statuses/{id}', [ReferentialController::class, 'updateVehicleStatus'])->name('vehicle-statuses.update');
            Route::put('/contract-types/{id}', [ReferentialController::class, 'updateContractType'])->name('contract-types.update');
            Route::put('/colors/{id}', [ReferentialController::class, 'updateColor'])->name('colors.update');
            Route::put('/banks/{bank}', [ReferentialController::class, 'updateBank'])->name('banks.update');
        });

        // Import
        Route::middleware('permission:referentiel.import')->group(function () {
            Route::post('/brands/import', [ReferentialController::class, 'importBrands'])->name('brands.import');
            Route::post('/models/import', [ReferentialController::class, 'importModels'])->name('models.import');
            Route::post('/models/import-combined', [ReferentialController::class, 'importBrandsModels'])->name('models.import-combined');
            Route::post('/structures/import', [ReferentialController::class, 'importStructures'])->name('structures.import');
            Route::post('/insurances/import', [ReferentialController::class, 'importInsurances'])->name('insurances.import');
            Route::post('/vehicle-categories/import', [ReferentialController::class, 'importVehicleCategories'])->name('vehicle-categories.import');
        });
    });

    // --- Utilisateurs ---
    Route::middleware('permission:admin.users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/export', [UserController::class, 'export'])->name('users.export');
    });

    Route::middleware('permission:admin.users.create')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
    });

    Route::middleware('permission:admin.users.update')->group(function () {
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/unlock', [UserController::class, 'unlock'])->name('users.unlock');
    });

    // --- Rôles & Permissions ---
    Route::middleware('permission:admin.users.view')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    });

    Route::middleware('permission:admin.users.create')->group(function () {
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    });

    Route::middleware('permission:admin.users.update')->group(function () {
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });

    // --- Rapports ---
    Route::middleware('permission:report.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/regional', [ReportController::class, 'regional'])->name('regional');
        Route::get('/compliance', [ReportController::class, 'compliance'])->name('compliance');
        Route::get('/agents', [ReportController::class, 'agents'])->name('agents');
        Route::get('/agents/{user}', [ReportController::class, 'agentShow'])->name('agents.show');
        Route::get('/financial-tracking', [ReportController::class, 'financialTracking'])->name('financial-tracking');
    });

    Route::middleware('permission:report.export')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/regional/export', [ReportController::class, 'regionalExport'])->name('regional.export');
        Route::get('/compliance/export', [ReportController::class, 'complianceExport'])->name('compliance.export');
    });

    // --- Notifications (tous les authentifies) ---
    Route::middleware('permission:notification.view')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    });

    // --- Audit ---
    Route::middleware('permission:admin.audit.view')->group(function () {
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/export', [AuditController::class, 'export'])->name('audit.export');
    });

    // ============ PHASE 2 ============

    // --- F42 Referentiels versionnes (admin fonctionnel) ---
    Route::middleware('permission:referential.view')->prefix('f42')->name('f42.')->group(function () {
        Route::get('/', [\App\Domain\Referential\Controllers\Web\F42\ReferentialCatalogController::class, 'index'])->name('index');

        // §États reporting (5 vues CDC) - avant {referential} pour éviter capture.
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/catalog', [\App\Domain\Referential\Controllers\Web\F42\ReferentialReportController::class, 'catalog'])->name('catalog');
            Route::get('/in-force', [\App\Domain\Referential\Controllers\Web\F42\ReferentialReportController::class, 'inForceAt'])->name('in_force');
            Route::get('/history', [\App\Domain\Referential\Controllers\Web\F42\ReferentialReportController::class, 'history'])->name('history');
            Route::get('/scheduled-ending', [\App\Domain\Referential\Controllers\Web\F42\ReferentialReportController::class, 'scheduledAndEnding'])->name('scheduled_ending');
            Route::get('/journal', [\App\Domain\Referential\Controllers\Web\F42\ReferentialReportController::class, 'journal'])->name('journal');
        });

        Route::get('/{referential}', [\App\Domain\Referential\Controllers\Web\F42\ReferentialCatalogController::class, 'show'])->name('show');
    });

    // --- F02 Renouvellement + rapprochement ---
    Route::middleware('permission:renewal.view')->prefix('f02')->name('f02.')->group(function () {
        Route::get('/', [\App\Domain\Incorporation\Controllers\Web\F02\RenewalController::class, 'index'])->name('index');
        // Lot 7 F02 : etat "Renouvellements avant echeance"
        Route::get('/early', [\App\Domain\Incorporation\Controllers\Web\F02\RenewalController::class, 'earlyIndex'])->name('early.index');
        Route::get('/vehicles/{vehicle}/early', [\App\Domain\Incorporation\Controllers\Web\F02\RenewalController::class, 'earlyForm'])->name('early.form');
    });

    Route::middleware('permission:renewal.manage')->prefix('f02')->name('f02.')->group(function () {
        Route::get('/lines/{line}/match', [\App\Domain\Incorporation\Controllers\Web\F02\RenewalController::class, 'matchForm'])->name('match.form');
        Route::post('/lines/{line}/match', [\App\Domain\Incorporation\Controllers\Web\F02\RenewalController::class, 'match'])->name('match');
        Route::delete('/lines/{line}/match', [\App\Domain\Incorporation\Controllers\Web\F02\RenewalController::class, 'unmatch'])->name('unmatch');
        Route::post('/vehicles/{vehicle}/early', [\App\Domain\Incorporation\Controllers\Web\F02\RenewalController::class, 'early'])->name('early');
    });

    Route::middleware('permission:referential.manage')->prefix('f42')->name('f42.')->group(function () {
        // Catalogue
        Route::get('/create/new', [\App\Domain\Referential\Controllers\Web\F42\ReferentialCatalogController::class, 'create'])->name('create');
        Route::post('/', [\App\Domain\Referential\Controllers\Web\F42\ReferentialCatalogController::class, 'store'])->name('store');
        Route::get('/{referential}/edit', [\App\Domain\Referential\Controllers\Web\F42\ReferentialCatalogController::class, 'edit'])->name('edit');
        Route::put('/{referential}', [\App\Domain\Referential\Controllers\Web\F42\ReferentialCatalogController::class, 'update'])->name('update');

        // Valeurs (versionnage temporel)
        Route::get('/{referential}/values/create', [\App\Domain\Referential\Controllers\Web\F42\ReferentialValueController::class, 'create'])->name('values.create');
        Route::post('/{referential}/values', [\App\Domain\Referential\Controllers\Web\F42\ReferentialValueController::class, 'store'])->name('values.store');
        Route::get('/{referential}/values/{value}/edit', [\App\Domain\Referential\Controllers\Web\F42\ReferentialValueController::class, 'edit'])->name('values.edit');
        Route::put('/{referential}/values/{value}', [\App\Domain\Referential\Controllers\Web\F42\ReferentialValueController::class, 'update'])->name('values.update');
        Route::post('/{referential}/values/{value}/deactivate', [\App\Domain\Referential\Controllers\Web\F42\ReferentialValueController::class, 'deactivate'])->name('values.deactivate');

        // Import CSV (P1-8)
        Route::get('/import/form', [\App\Domain\Referential\Controllers\Web\F42\ReferentialImportController::class, 'form'])->name('import.form');
        Route::get('/import/template', [\App\Domain\Referential\Controllers\Web\F42\ReferentialImportController::class, 'template'])->name('import.template');
        Route::post('/import', [\App\Domain\Referential\Controllers\Web\F42\ReferentialImportController::class, 'import'])->name('import.run');
    });

    // --- F41 Grille des vehicules ---
    Route::middleware('permission:grid.view')->prefix('f41')->name('f41.')->group(function () {
        Route::get('/', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'index'])->name('index');

        // §États (5 vues CDC) - avant {grid} pour eviter capture.
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/active', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridReportController::class, 'active'])->name('active');
            Route::get('/history', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridReportController::class, 'history'])->name('history');
            Route::get('/substitutions', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridReportController::class, 'substitutions'])->name('substitutions');
            Route::get('/inactive-in-fleet', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridReportController::class, 'inactiveStillInFleet'])->name('inactive_in_fleet');
            Route::get('/to-reorient', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridReportController::class, 'toReorient'])->name('to_reorient');
        });

        Route::get('/{grid}', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'show'])->name('show');
        Route::get('/{grid}/export/csv', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'exportCsv'])->name('export.csv');
        Route::get('/{grid}/models/{model}', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'show'])->name('models.show');
    });

    Route::middleware('permission:grid.manage')->prefix('f41')->name('f41.')->group(function () {
        // Grilles
        Route::get('/create/new', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'create'])->name('create');
        Route::post('/', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'store'])->name('store');
        Route::post('/{grid}/submit', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'submit'])->name('submit');
        Route::post('/{grid}/archive', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'archive'])->name('archive');

        // Modeles
        Route::get('/{grid}/models/create/new', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'create'])->name('models.create');
        Route::post('/{grid}/models', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'store'])->name('models.store');
        Route::get('/{grid}/models/{model}/edit', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'edit'])->name('models.edit');
        Route::put('/{grid}/models/{model}', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'update'])->name('models.update');
        Route::post('/{grid}/models/{model}/activate', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'activate'])->name('models.activate');
        Route::post('/{grid}/models/{model}/deactivate', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'deactivate'])->name('models.deactivate');
        Route::get('/{grid}/models/{model}/substitute', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'substituteForm'])->name('models.substitute.form');
        Route::post('/{grid}/models/{model}/substitute', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'substitute'])->name('models.substitute');
    });

    // --- F41 Validation (strict 4-yeux : validateur_dla uniquement) ---
    Route::middleware('permission:grid.validate')->prefix('f41')->name('f41.')->group(function () {
        Route::post('/{grid}/validate', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'validateGrid'])->name('validate');
        Route::post('/{grid}/reject', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'reject'])->name('reject');
    });

    // --- F41 Suppression (grid.delete) ---
    Route::middleware('permission:grid.delete')->prefix('f41')->name('f41.')->group(function () {
        Route::delete('/{grid}', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridController::class, 'destroy'])->name('destroy');
        Route::delete('/{grid}/models/{model}', [\App\Domain\VehicleGrid\Controllers\Web\F41\GridModelController::class, 'destroy'])->name('models.destroy');
    });

    // --- F01 Programme budgetaire (DBCG) ---
    Route::middleware('permission:program.view')->prefix('f01')->name('f01.')->group(function () {
        Route::get('/', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'index'])->name('index');
        Route::get('/template', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramImportController::class, 'template'])->name('template');
        Route::get('/{program}', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'show'])->name('show');
        Route::get('/{program}/reports', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'reports'])->name('reports');
        Route::get('/{program}/export', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'export'])->name('export');
    });

    Route::middleware('permission:program.manage')->prefix('f01')->name('f01.')->group(function () {
        Route::get('/create/new', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'create'])->name('create');
        Route::post('/', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'store'])->name('store');

        // Edition / Suppression programme (brouillon uniquement)
        Route::get('/{program}/edit', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'edit'])->name('edit');
        Route::put('/{program}', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'update'])->name('update');
        Route::delete('/{program}', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'destroy'])->name('destroy');

        // Workflow import (BPMN F01 CDC p.22-23)
        Route::get('/import/form', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramImportController::class, 'form'])->name('import.form');
        Route::post('/import/preview', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramImportController::class, 'preview'])->name('import.preview');
        Route::post('/import/commit', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramImportController::class, 'commit'])->name('import.commit');

        // Boucle de correction CDC p.23 : correction en ligne des lignes rejetees
        Route::get('/import/correct-inline', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramImportController::class, 'correctInline'])->name('import.correct-inline');
        Route::post('/import/correct-inline', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramImportController::class, 'applyInlineCorrections'])->name('import.correct-inline.apply');

        // CRUD lignes de programme
        Route::get('/{program}/lines/create', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramLineController::class, 'create'])->name('lines.create');
        Route::post('/{program}/lines', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramLineController::class, 'store'])->name('lines.store');
        Route::get('/{program}/lines/{line}/edit', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramLineController::class, 'edit'])->name('lines.edit');
        Route::put('/{program}/lines/{line}', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramLineController::class, 'update'])->name('lines.update');
        Route::delete('/{program}/lines/{line}', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramLineController::class, 'destroy'])->name('lines.destroy');

        // Revision tracee (RG-F01-09)
        Route::get('/{program}/revise', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramRevisionController::class, 'form'])->name('revise.form');
        Route::post('/{program}/revise', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramRevisionController::class, 'apply'])->name('revise');
    });

    Route::middleware('permission:program.validate')->prefix('f01')->name('f01.')->group(function () {
        Route::get('/{program}/validate', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'validateForm'])->name('validateForm');
        Route::post('/{program}/validate', [\App\Domain\Incorporation\Controllers\Web\F01\ProgramController::class, 'validateProgram'])->name('validate');
    });

    // --- F05 Lettre de commande (PDF + Word + versioning) ---
    Route::middleware('permission:order.view')->prefix('f05')->name('f05.')->group(function () {
        Route::get('/', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'index'])->name('index');
        Route::get('/{order}', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'show'])->name('show');
        Route::get('/{order}/preview', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'preview'])->name('preview');
        Route::get('/{order}/versions/{version}/download/{kind}', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'downloadVersion'])
            ->where('kind', 'pdf|word|signed')
            ->name('versions.download');
    });

    Route::middleware('permission:order.manage')->prefix('f05')->name('f05.')->group(function () {
        Route::get('/create/new', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'create'])->name('create');
        Route::post('/', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'store'])->name('store');
        Route::get('/{order}/edit', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'edit'])->name('edit');
        Route::put('/{order}', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'update'])->name('update');
        Route::post('/{order}/lines', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'addLines'])->name('lines.add');

        // BPMN P1-8 : DLA soumet la pro forma à la DCGFL pour signature
        Route::post('/{order}/submit-dcgfl', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'submitToDcgfl'])->name('submitDcgfl');

        // Workflow envoi/accuse
        Route::get('/{order}/send', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'sendForm'])->name('send.form');
        Route::post('/{order}/send', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'send'])->name('send');
        Route::get('/{order}/ack', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'ackForm'])->name('ack.form');
        Route::post('/{order}/ack', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'ack'])->name('ack');
        Route::post('/{order}/cancel', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'cancel'])->name('cancel');

        // Versions
        Route::post('/{order}/versions/{version}/regenerate', [\App\Domain\Incorporation\Controllers\Web\F05\OrderVersionController::class, 'regenerate'])->name('versions.regenerate');
    });

    // BPMN P1-8 : DCGFL signe la pro forma (permission dédiée)
    Route::middleware('permission:order.sign')->prefix('f05')->name('f05.')->group(function () {
        Route::post('/{order}/dcgfl-sign', [\App\Domain\Incorporation\Controllers\Web\F05\OrderController::class, 'dcgflSign'])->name('dcgflSign');
    });

    // F05 Reporting (§États et reporting)
    Route::middleware('permission:order.view')->prefix('f05/reports')->name('f05.reports.')->group(function () {
        Route::get('/registry', [\App\Domain\Incorporation\Controllers\Web\F05\OrderReportController::class, 'registry'])->name('registry');
        Route::get('/registry/export.csv', [\App\Domain\Incorporation\Controllers\Web\F05\OrderReportController::class, 'exportRegistryCsv'])->name('registry.export');
        Route::get('/late', [\App\Domain\Incorporation\Controllers\Web\F05\OrderReportController::class, 'lateDeliveries'])->name('late');
        Route::get('/pending', [\App\Domain\Incorporation\Controllers\Web\F05\OrderReportController::class, 'pendingQuantities'])->name('pending');
    });

    Route::middleware('permission:order.sign')->prefix('f05')->name('f05.')->group(function () {
        Route::get('/{order}/versions/{version}/upload-signed', [\App\Domain\Incorporation\Controllers\Web\F05\OrderVersionController::class, 'uploadSignedForm'])->name('versions.uploadSigned.form');
        Route::post('/{order}/versions/{version}/upload-signed', [\App\Domain\Incorporation\Controllers\Web\F05\OrderVersionController::class, 'uploadSigned'])->name('versions.uploadSigned');
    });

    // --- F06 Financement (DFC) ---
    Route::middleware('permission:financing.view')->prefix('f06')->name('f06.')->group(function () {
        Route::get('/', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingController::class, 'index'])->name('index');
        // §États et reporting
        Route::get('/reports/by-bank', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingReportController::class, 'byBank'])->name('reports.byBank');
        Route::get('/reports/by-bank/export.csv', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingReportController::class, 'exportByBankCsv'])->name('reports.byBank.export');
        Route::get('/reports/pending', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingReportController::class, 'pending'])->name('reports.pending');
        Route::get('/{financing}', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingController::class, 'show'])->name('show');
    });

    Route::middleware('permission:financing.manage')->prefix('f06')->name('f06.')->group(function () {
        Route::get('/create/new', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingController::class, 'create'])->name('create');
        Route::post('/', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingController::class, 'store'])->name('store');
        // Fonds propres (J@DE)
        Route::get('/{financing}/funds-own/edit', [\App\Domain\Incorporation\Controllers\Web\F06\FundsOwnController::class, 'edit'])->name('funds-own.edit');
        Route::put('/{financing}/funds-own', [\App\Domain\Incorporation\Controllers\Web\F06\FundsOwnController::class, 'update'])->name('funds-own.update');
        // Credit-bail
        Route::get('/{financing}/credit-bail/edit', [\App\Domain\Incorporation\Controllers\Web\F06\CreditBailController::class, 'edit'])->name('credit-bail.edit');
        Route::put('/{financing}/credit-bail', [\App\Domain\Incorporation\Controllers\Web\F06\CreditBailController::class, 'update'])->name('credit-bail.update');

        // BPMN Validateur DFC
        Route::post('/{financing}/approve', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingController::class, 'approve'])->name('approve');
        Route::post('/{financing}/reject', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingController::class, 'reject'])->name('reject');
        // BPMN étape 3 : DLA transmet dossier
        Route::post('/{financing}/transmit-dossier', [\App\Domain\Incorporation\Controllers\Web\F06\FinancingController::class, 'transmitDossier'])->name('transmitDossier');
    });

    // --- F04 Sourcing + offres comparatives ---
    Route::middleware('permission:sourcing.view')->prefix('f04')->name('f04.')->group(function () {
        Route::get('/', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingController::class, 'index'])->name('index');
        Route::get('/{sourcing}', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingController::class, 'show'])->name('show');
    });

    Route::middleware('permission:sourcing.manage')->prefix('f04')->name('f04.')->group(function () {
        Route::get('/create/new', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingController::class, 'create'])->name('create');
        Route::post('/', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingController::class, 'store'])->name('store');
        Route::get('/{sourcing}/edit', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingController::class, 'edit'])->name('edit');
        Route::put('/{sourcing}', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingController::class, 'update'])->name('update');

        // Offres comparatives
        Route::get('/{sourcing}/offers/create', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingOfferController::class, 'create'])->name('offers.create');
        Route::post('/{sourcing}/offers', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingOfferController::class, 'store'])->name('offers.store');
        Route::get('/{sourcing}/offers/{offer}/edit', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingOfferController::class, 'edit'])->name('offers.edit');
        Route::put('/{sourcing}/offers/{offer}', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingOfferController::class, 'update'])->name('offers.update');
        // CT-F04-01 : la retention passe par un formulaire qui exige un motif codifié si
        // le modèle de l'offre diffère du modèle budgété.
        Route::get('/{sourcing}/offers/{offer}/retain', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingOfferController::class, 'retainForm'])->name('offers.retainForm');
        Route::post('/{sourcing}/offers/{offer}/retain', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingOfferController::class, 'retain'])->name('offers.retain');
        Route::delete('/{sourcing}/offers/{offer}', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingOfferController::class, 'destroy'])->name('offers.destroy');
    });

    Route::middleware('permission:sourcing.validate')->prefix('f04')->name('f04.')->group(function () {
        Route::get('/{sourcing}/validate', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingController::class, 'validateForm'])->name('validateForm');
        Route::post('/{sourcing}/validate', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingController::class, 'validateSourcing'])->name('validate');
    });

    // --- F04 Reporting (CDC §États et reporting) ---
    Route::middleware('permission:sourcing.view')->prefix('f04/reports')->name('f04.reports.')->group(function () {
        Route::get('/variances', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingReportController::class, 'variances'])->name('variances');
        Route::get('/variances/export.csv', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingReportController::class, 'exportVariancesCsv'])->name('variances.export');
        Route::get('/{sourcing}/comparison.csv', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingReportController::class, 'exportComparisonCsv'])->name('comparison.export');
        Route::get('/{sourcing}/synthesis.docx', [\App\Domain\Incorporation\Controllers\Web\F04\SourcingReportController::class, 'downloadSynthesis'])->name('synthesis.download');
    });

    // --- F03 Demandes hors budget ---
    Route::middleware('permission:out_of_budget.view')->prefix('f03')->name('f03.')->group(function () {
        Route::get('/', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'index'])->name('index');
        // CDC F03 "États et reporting" : registre CSV + cumul par exercice/direction
        Route::get('/registre/export.csv', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'exportCsv'])->name('export');
        Route::get('/registre/cumul', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'summary'])->name('summary');
        // Lot 6 F03 : telechargement des pieces jointes (owner + DBCG/DCGFL)
        Route::get('/attachments/{attachment}/download', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'downloadAttachment'])->name('attachments.download');
        Route::get('/{request}', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'show'])->name('show');
    });

    Route::middleware('permission:out_of_budget.manage')->prefix('f03')->name('f03.')->group(function () {
        Route::get('/create/new', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'create'])->name('create');
        Route::post('/', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'store'])->name('store');
        Route::get('/{request}/edit', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'edit'])->name('edit');
        Route::put('/{outOfBudgetRequest}', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'update'])->name('update');
        Route::post('/{request}/submit', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'submit'])->name('submit');
        Route::get('/{request}/cancel', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'cancelForm'])->name('cancel.form');
        Route::post('/{outOfBudgetRequest}/cancel', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetController::class, 'cancel'])->name('cancel');
    });

    Route::middleware('permission:out_of_budget.validate_dbcg')->prefix('f03')->name('f03.')->group(function () {
        Route::get('/{request}/validate-dbcg', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'validateDbcgForm'])->name('validate.dbcg.form');
        Route::post('/{request}/validate-dbcg', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'validateDbcg'])->name('validate.dbcg');
        Route::get('/{request}/reject', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'rejectForm'])->name('reject.form');
        Route::post('/{request}/reject', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'reject'])->name('reject');
        Route::get('/{request}/complement', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'requestComplementForm'])->name('complement.form');
        Route::post('/{request}/complement', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'requestComplement'])->name('complement');
        Route::get('/{request}/report', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'reportForm'])->name('report.form');
        Route::post('/{request}/report', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'report'])->name('report');
    });

    Route::middleware('permission:out_of_budget.validate_dcgfl')->prefix('f03')->name('f03.')->group(function () {
        Route::get('/{request}/validate-dcgfl', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'validateDcgflForm'])->name('validate.dcgfl.form');
        Route::post('/{request}/validate-dcgfl', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'validateDcgfl'])->name('validate.dcgfl');
        // CDC BPMN F03 etape 2 : DCGFL peut rejeter / reporter / demander un complement.
        Route::get('/{request}/dcgfl/reject', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'rejectDcgflForm'])->name('reject.dcgfl.form');
        Route::post('/{request}/dcgfl/reject', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'rejectDcgfl'])->name('reject.dcgfl');
        Route::get('/{request}/dcgfl/report', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'reportDcgflForm'])->name('report.dcgfl.form');
        Route::post('/{request}/dcgfl/report', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'reportDcgfl'])->name('report.dcgfl');
        Route::get('/{request}/dcgfl/complement', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'complementDcgflForm'])->name('complement.dcgfl.form');
        Route::post('/{request}/dcgfl/complement', [\App\Domain\Incorporation\Controllers\Web\F03\OutOfBudgetValidationController::class, 'complementDcgfl'])->name('complement.dcgfl');
    });

    // --- F08 Immatriculation (DLA + DBCG) ---
    Route::middleware('permission:registration.view')->prefix('f08')->name('f08.')->group(function () {
        Route::get('/', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'index'])->name('index');

        // §États CDC (2 vues)
        Route::get('/reports/provisionals', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationReportController::class, 'provisionals'])->name('reports.provisionals');
        Route::get('/reports/provisionals/export', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationReportController::class, 'exportProvisionalsCsv'])->name('reports.provisionals.export');
        Route::get('/reports/definitives', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationReportController::class, 'definitives'])->name('reports.definitives');

        Route::get('/{registration}', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'show'])->name('show');
    });

    Route::middleware('permission:registration.manage')->prefix('f08')->name('f08.')->group(function () {
        Route::get('/provisional/create', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'createProvisional'])->name('create.provisional');
        Route::post('/provisional', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'storeProvisional'])->name('store.provisional');
        Route::get('/definitive/create', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'createDefinitive'])->name('create.definitive');
        Route::post('/definitive', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'storeDefinitive'])->name('store.definitive');
        Route::get('/{registration}/edit', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'edit'])->name('edit');
        Route::put('/{registration}', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'update'])->name('update');
    });

    Route::middleware('permission:registration.verify_dbcg')->prefix('f08')->name('f08.')->group(function () {
        Route::get('/{registration}/verify', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'verifyForm'])->name('verify.form');
        Route::put('/{registration}/verify', [\App\Domain\Incorporation\Controllers\Web\F08\RegistrationController::class, 'verify'])->name('verify');
    });

    // --- F07 Reception + controle conformite (CDC Phase 2) ---
    Route::middleware('permission:delivery.view')->prefix('f07')->name('f07.')->group(function () {
        Route::get('/', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'index'])->name('index');

        // Reporting §États (3 vues CDC)
        Route::get('/reports/by-period', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryReportController::class, 'byPeriod'])->name('reports.by-period');
        Route::get('/reports/by-period/export', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryReportController::class, 'exportByPeriodCsv'])->name('reports.by-period.export');
        Route::get('/reports/reserves', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryReportController::class, 'reserves'])->name('reports.reserves');
        Route::get('/reports/delays', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryReportController::class, 'delays'])->name('reports.delays');

        Route::get('/{delivery}', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'show'])->name('show');
    });

    Route::middleware('permission:delivery.manage')->prefix('f07')->name('f07.')->group(function () {
        Route::get('/create/new', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'create'])->name('create');
        Route::post('/', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'store'])->name('store');

        // BPMN — avis de disponibilité concessionnaire
        Route::post('/notify-availability', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'notifyAvailability'])->name('notifyAvailability');

        Route::get('/{delivery}/edit', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'edit'])->name('edit');
        Route::put('/{delivery}', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'update'])->name('update');

        // Reserves (ecarts de conformite)
        Route::get('/{delivery}/reserves/create', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryReserveController::class, 'create'])->name('reserves.create');
        Route::post('/{delivery}/reserves', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryReserveController::class, 'store'])->name('reserves.store');
        Route::get('/{delivery}/reserves/{reserve}/edit', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryReserveController::class, 'edit'])->name('reserves.edit');
        Route::post('/{delivery}/reserves/{reserve}/lift', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryReserveController::class, 'lift'])->name('reserves.lift');

        // Damages (dommages physiques, photos obligatoires)
        Route::post('/{delivery}/damages', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'storeDamage'])->name('damages.store');
    });

    Route::middleware('permission:delivery.validate')->prefix('f07')->name('f07.')->group(function () {
        Route::get('/{delivery}/validate', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'validateForm'])->name('validateForm');
        Route::post('/{delivery}/validate', [\App\Domain\Incorporation\Controllers\Web\F07\DeliveryController::class, 'validateDelivery'])->name('validate');
    });

    // --- F09 Dossier photographique progressif (MVP1 : etape 'reception') ---
    Route::middleware('permission:photos.manage')->prefix('f09')->name('f09.')->group(function () {
        Route::get('/vehicles/{vehicle}', [\App\Domain\Incorporation\Controllers\Web\F09\PhotoController::class, 'index'])->name('index');
        Route::get('/vehicles/{vehicle}/upload', [\App\Domain\Incorporation\Controllers\Web\F09\PhotoController::class, 'create'])->name('create');
        Route::post('/vehicles/{vehicle}/upload', [\App\Domain\Incorporation\Controllers\Web\F09\PhotoController::class, 'store'])->name('store');
        Route::post('/vehicles/{vehicle}/upload-batch', [\App\Domain\Incorporation\Controllers\Web\F09\PhotoController::class, 'storeBatch'])->name('storeBatch');
        Route::delete('/vehicles/{vehicle}/photos/{photo}', [\App\Domain\Incorporation\Controllers\Web\F09\PhotoController::class, 'destroy'])->name('destroy');
    });
});
