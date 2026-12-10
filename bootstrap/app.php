<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withSchedule(function (Schedule $schedule): void {
        // Phase 0 L1-08 : vérifie l'intégrité de la chaîne de hash audit_logs
        $schedule->command('audit:verify-chain')->weeklyOn(1, '02:00')->withoutOverlapping();
        // F02 : recalcul des dates théoriques de renouvellement
        $schedule->command('renewal:update-dates')->dailyAt('01:00')->withoutOverlapping();
        // F03 RG-F03-09 : réouverture des demandes hors budget reportées à la date de réexamen
        $schedule->command('oob:reexamine')->dailyAt('07:00')->withoutOverlapping();
        // F03 CT-F03-06 : alerte DBCG/DCGFL si une decision tarde (>5j par defaut)
        $schedule->command('oob:decision-overdue-alert')->dailyAt('08:00')->withoutOverlapping();
        // F08 RG-F08-04 : alerte expiration plaque provisoire (PRM-09)
        $schedule->command('registration:expiry-alert')->dailyAt('08:00')->withoutOverlapping();
        // F02 RG-F02-02 : alerte véhicules à renouveler (PRM-03)
        $schedule->command('renewal:due-alert')->dailyAt('08:15')->withoutOverlapping();
        // F06 RG-F06-11 : alerte fin théorique financement (PRM-10)
        $schedule->command('financing:ending-alert')->dailyAt('08:30')->withoutOverlapping();
        // F05 CT-F05-04 : alerte accusé réception manquant (PRM-19)
        $schedule->command('orders:ack-alert')->dailyAt('09:00')->withoutOverlapping();
        // F05 CT-F05-05 : alerte retard de livraison annoncée
        $schedule->command('orders:delivery-delay-alert')->dailyAt('09:15')->withoutOverlapping();
        // F06 — alerte contrat crédit-bail non signé / bon de financement absent
        $schedule->command('financing:contract-overdue-alert')->dailyAt('09:30')->withoutOverlapping();
        // F06 — point commandes véhicules hebdomadaire (lundi 08:00) pour DL, DBCG, DFC
        $schedule->command('financing:point-report')->weeklyOn(1, '08:00')->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'audit' => \App\Domain\Audit\Middleware\AuditLogMiddleware::class,
        ]);
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INSUFFICIENT_PERMISSIONS',
                        'message' => 'Vous n\'avez pas les permissions necessaires pour cette action.',
                    ],
                    'timestamp' => now()->toIso8601String(),
                ], 403);
            }

            abort(403, 'Vous n\'avez pas les permissions necessaires pour cette action.');
        });
    })->create();
