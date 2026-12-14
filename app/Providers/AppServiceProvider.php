<?php

namespace App\Providers;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Observers\AuditLogObserver;
use App\Domain\User\Models\User;
use App\Domain\User\Observers\UserObserver;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('fr');
        Paginator::defaultView('vendor.pagination.pills');
        User::observe(UserObserver::class);
        AuditLog::observe(AuditLogObserver::class);
    }
}
