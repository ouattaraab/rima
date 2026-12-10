<?php

use App\Domain\User\Controllers\Api\AdminController;
use App\Domain\Auth\Controllers\Api\AuthController;
use App\Domain\Dashboard\Controllers\Api\DashboardController;
use App\Domain\Vehicle\Controllers\Api\MediaController;
use App\Domain\Notification\Controllers\Api\NotificationController;
use App\Domain\Ocr\Controllers\Api\OcrController;
use App\Domain\Referential\Controllers\Api\ReferentialController;
use App\Domain\Vehicle\Controllers\Api\SodeciVehicleController;
use App\Domain\Vehicle\Controllers\Api\VehicleController;
use App\Domain\Fuel\Controllers\Api\FuelController;
use App\Domain\Maintenance\Controllers\Api\MaintenanceController;
use App\Domain\Compliance\Controllers\Api\ComplianceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PRIMA API Routes - v1
|--------------------------------------------------------------------------
| Prefix: /api/v1 (configure dans bootstrap/app.php)
| Authorization: Spatie/laravel-permission (permissions granulaires)
*/

// ============ PUBLIC ============
Route::post('/auth/login', [AuthController::class, 'login']);

// ============ AUTHENTIFIE (Sanctum) ============
Route::middleware(['auth:sanctum', 'audit'])->group(function () {

    // --- Auth (pas de permission specifique) ---
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // --- Vehicules CIDEC : lecture ---
    Route::middleware('permission:vehicle.view')->group(function () {
        Route::get('/vehicles', [VehicleController::class, 'index']);
        Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show']);
        Route::post('/vehicles/find-existing', [VehicleController::class, 'findExisting']);
    });

    // --- Vehicules CIDEC : creation ---
    Route::middleware('permission:vehicle.create')->group(function () {
        Route::post('/vehicles', [VehicleController::class, 'store']);
    });

    // --- Vehicules CIDEC : modification ---
    Route::middleware('permission:vehicle.update')->group(function () {
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update']);
    });

    // --- Vehicules CIDEC : suppression ---
    Route::middleware('permission:vehicle.delete')->group(function () {
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy']);
    });

    // --- Vehicules CIDEC : synchronisation ---
    Route::middleware('permission:vehicle.sync')->group(function () {
        Route::post('/vehicles/{vehicle}/sync', [VehicleController::class, 'sync']);
        Route::post('/vehicles/batch-sync', [VehicleController::class, 'batchSync']);
    });

    // --- Media ---
    Route::middleware('permission:media.view')->group(function () {
        Route::get('/media/{photo}', [MediaController::class, 'show']);
    });

    Route::middleware('permission:media.upload')->group(function () {
        Route::post('/media/upload', [MediaController::class, 'upload']);
    });

    Route::middleware('permission:media.delete')->group(function () {
        Route::delete('/media/{photo}', [MediaController::class, 'destroy']);
    });

    // --- OCR ---
    Route::middleware('permission:ocr.use')->group(function () {
        Route::post('/ocr/registration', [OcrController::class, 'recognizeRegistration']);
        Route::post('/ocr/chassis', [OcrController::class, 'recognizeChassis']);
    });

    // --- Referentiels : lecture (tous les authentifies ayant referentiel.view) ---
    Route::middleware('permission:referentiel.view')->group(function () {
        Route::get('/referentials/brands', [ReferentialController::class, 'brands']);
        Route::get('/referentials/models', [ReferentialController::class, 'models']);
        Route::get('/referentials/structures', [ReferentialController::class, 'structures']);
        Route::get('/referentials/insurance-companies', [ReferentialController::class, 'insuranceCompanies']);
        Route::get('/referentials/directions', [ReferentialController::class, 'directions']);
        Route::get('/referentials/vehicle-types', [ReferentialController::class, 'vehicleTypes']);
        Route::get('/referentials/vehicle-categories', [ReferentialController::class, 'vehicleCategories']);
        Route::get('/referentials/fuel-types', [ReferentialController::class, 'fuelTypes']);
        Route::get('/referentials/transmissions', [ReferentialController::class, 'transmissions']);
        Route::get('/referentials/vehicle-statuses', [ReferentialController::class, 'vehicleStatuses']);
        Route::get('/referentials/contract-types', [ReferentialController::class, 'contractTypes']);
        Route::get('/referentials/colors', [ReferentialController::class, 'colors']);
        Route::get('/referentials/banks', [ReferentialController::class, 'banks']);
    });

    // --- Referentiels : creation ---
    Route::middleware('permission:referentiel.create')->group(function () {
        Route::post('/referentials/brands', [ReferentialController::class, 'storeBrand']);
        Route::post('/referentials/models', [ReferentialController::class, 'storeModel']);
        Route::post('/referentials/structures', [ReferentialController::class, 'storeStructure']);
        Route::post('/referentials/insurance-companies', [ReferentialController::class, 'storeInsuranceCompany']);
        Route::post('/referentials/directions', [ReferentialController::class, 'storeDirection']);
        Route::post('/referentials/vehicle-types', [ReferentialController::class, 'storeVehicleType']);
        Route::post('/referentials/vehicle-categories', [ReferentialController::class, 'storeVehicleCategory']);
        Route::post('/referentials/fuel-types', [ReferentialController::class, 'storeFuelType']);
        Route::post('/referentials/transmissions', [ReferentialController::class, 'storeTransmission']);
        Route::post('/referentials/vehicle-statuses', [ReferentialController::class, 'storeVehicleStatus']);
        Route::post('/referentials/contract-types', [ReferentialController::class, 'storeContractType']);
        Route::post('/referentials/colors', [ReferentialController::class, 'storeColor']);
        Route::post('/referentials/banks', [ReferentialController::class, 'storeBank']);
    });

    // --- Referentiels : modification ---
    Route::middleware('permission:referentiel.update')->group(function () {
        Route::put('/referentials/brands/{brand}', [ReferentialController::class, 'updateBrand']);
        Route::put('/referentials/models/{model}', [ReferentialController::class, 'updateModel']);
        Route::put('/referentials/structures/{structure}', [ReferentialController::class, 'updateStructure']);
        Route::put('/referentials/insurance-companies/{company}', [ReferentialController::class, 'updateInsuranceCompany']);
        Route::put('/referentials/directions/{direction}', [ReferentialController::class, 'updateDirection']);
        Route::put('/referentials/vehicle-types/{id}', [ReferentialController::class, 'updateVehicleType']);
        Route::put('/referentials/vehicle-categories/{id}', [ReferentialController::class, 'updateVehicleCategory']);
        Route::put('/referentials/fuel-types/{id}', [ReferentialController::class, 'updateFuelType']);
        Route::put('/referentials/transmissions/{id}', [ReferentialController::class, 'updateTransmission']);
        Route::put('/referentials/vehicle-statuses/{id}', [ReferentialController::class, 'updateVehicleStatus']);
        Route::put('/referentials/contract-types/{id}', [ReferentialController::class, 'updateContractType']);
        Route::put('/referentials/colors/{id}', [ReferentialController::class, 'updateColor']);
        Route::put('/referentials/banks/{bank}', [ReferentialController::class, 'updateBank']);
    });

    // --- SODECI Vehicules : consultation ---
    Route::middleware('permission:vehicle.view')->group(function () {
        Route::get('/sodeci/vehicles', [SodeciVehicleController::class, 'index']);
        Route::get('/sodeci/vehicles/{vehicle}', [SodeciVehicleController::class, 'show']);
    });

    // --- SODECI Vehicules : validation ---
    Route::middleware('permission:vehicle.validate')->group(function () {
        Route::post('/sodeci/vehicles/{vehicle}/validate', [SodeciVehicleController::class, 'validateVehicle']);
    });

    // --- SODECI Vehicules : rejet ---
    Route::middleware('permission:vehicle.reject')->group(function () {
        Route::post('/sodeci/vehicles/{vehicle}/reject', [SodeciVehicleController::class, 'reject']);
    });

    // --- SODECI Vehicules : export ---
    Route::middleware('permission:vehicle.export')->group(function () {
        Route::get('/sodeci/vehicles-export', [SodeciVehicleController::class, 'export']);
    });

    // --- SODECI Vehicules : modification admin ---
    Route::middleware('permission:vehicle.update')->group(function () {
        Route::put('/sodeci/vehicles/{vehicle}', [SodeciVehicleController::class, 'update']);
    });

    // --- SODECI Vehicules : donnees financieres ---
    Route::middleware('permission:financial.update_dfc|financial.update_dbcg')->group(function () {
        Route::put('/sodeci/vehicles/{vehicle}/financial', [SodeciVehicleController::class, 'updateFinancial']);
    });

    // --- Dashboard ---
    Route::middleware('permission:dashboard.view')->group(function () {
        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
        Route::get('/dashboard/by-agent', [DashboardController::class, 'byAgent']);
        Route::get('/dashboard/map', [DashboardController::class, 'map']);
    });

    // --- Notifications ---
    Route::middleware('permission:notification.view')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    });

    // --- Admin : roles ---
    Route::middleware('permission:admin.users.view')->group(function () {
        Route::get('/admin/roles', [AdminController::class, 'roles']);
    });

    // --- Carburant ---
    Route::prefix('fuel')->group(function () {
        Route::middleware('permission:carburant.view')->group(function () {
            Route::get('/', [FuelController::class, 'index']);
            Route::get('/export', [FuelController::class, 'export']);
            Route::get('/stats', [FuelController::class, 'stats']);
            Route::get('/quotas', [FuelController::class, 'quotas']);
            Route::get('/{id}', [FuelController::class, 'show']);
        });

        Route::middleware('permission:carburant.create')->group(function () {
            Route::post('/', [FuelController::class, 'store']);
            Route::post('/quotas', [FuelController::class, 'storeQuota']);
            Route::delete('/{id}', [FuelController::class, 'destroy']);
            Route::delete('/quotas/{id}', [FuelController::class, 'deleteQuota']);
        });

        Route::middleware('permission:carburant.update')->group(function () {
            Route::put('/{id}', [FuelController::class, 'update']);
            Route::put('/quotas/{id}', [FuelController::class, 'updateQuota']);
        });

        Route::middleware('permission:carburant.validate')->group(function () {
            Route::post('/{id}/validate', [FuelController::class, 'validateRecord']);
            Route::post('/{id}/reject', [FuelController::class, 'reject']);
        });

        Route::middleware('permission:carburant.import')->group(function () {
            Route::post('/import', [FuelController::class, 'import']);
        });
    });

    // --- Maintenance ---
    Route::prefix('maintenance')->group(function () {
        Route::middleware('permission:maintenance.view')->group(function () {
            Route::get('/', [MaintenanceController::class, 'index']);
            Route::get('/export', [MaintenanceController::class, 'export']);
            Route::get('/stats', [MaintenanceController::class, 'stats']);
            Route::get('/garages', [MaintenanceController::class, 'garages']);
            Route::get('/{id}', [MaintenanceController::class, 'show']);
        });

        Route::middleware('permission:maintenance.create')->group(function () {
            Route::post('/', [MaintenanceController::class, 'store']);
            Route::post('/garages', [MaintenanceController::class, 'storeGarage']);
            Route::delete('/{id}', [MaintenanceController::class, 'destroy']);
        });

        Route::middleware('permission:maintenance.update')->group(function () {
            Route::put('/{id}', [MaintenanceController::class, 'update']);
            Route::post('/{id}/start', [MaintenanceController::class, 'startWork']);
            Route::post('/{id}/cancel', [MaintenanceController::class, 'cancelOrder']);
            Route::put('/garages/{id}', [MaintenanceController::class, 'updateGarage']);
        });

        Route::middleware('permission:maintenance.close')->group(function () {
            Route::post('/{id}/complete', [MaintenanceController::class, 'completeOrder']);
        });
    });

    // --- Conformite ---
    Route::prefix('compliance')->group(function () {
        Route::middleware('permission:conformite.view')->group(function () {
            Route::get('/', [ComplianceController::class, 'dashboard']);
            Route::get('/alerts', [ComplianceController::class, 'alerts']);
            Route::get('/violations', [ComplianceController::class, 'violations']);
            Route::get('/violations/export', [ComplianceController::class, 'exportViolations']);
            Route::get('/stats', [ComplianceController::class, 'stats']);
            Route::get('/violations/{id}', [ComplianceController::class, 'showViolation']);
        });

        Route::middleware('permission:conformite.create')->group(function () {
            Route::post('/violations', [ComplianceController::class, 'storeViolation']);
            Route::delete('/violations/{id}', [ComplianceController::class, 'deleteViolation']);
        });

        Route::middleware('permission:conformite.update')->group(function () {
            Route::put('/violations/{id}', [ComplianceController::class, 'updateViolation']);
            Route::post('/alerts/{id}/resolve', [ComplianceController::class, 'resolveAlert']);
        });
    });

    // --- Admin : utilisateurs ---
    Route::middleware('permission:admin.users.view')->group(function () {
        Route::get('/admin/users', [AdminController::class, 'users']);
    });

    Route::middleware('permission:admin.users.create')->group(function () {
        Route::post('/admin/users', [AdminController::class, 'storeUser']);
    });

    Route::middleware('permission:admin.users.update')->group(function () {
        Route::put('/admin/users/{user}', [AdminController::class, 'updateUser']);
    });

    // --- Admin : audit ---
    Route::middleware('permission:admin.audit.view')->group(function () {
        Route::get('/admin/audit-logs', [AdminController::class, 'auditLogs']);
    });
});
