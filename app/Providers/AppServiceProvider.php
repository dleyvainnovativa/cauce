<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use App\Listeners\WorkflowNotificationSubscriber;
use App\Policies\DepartmentPolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Share one instance per request so the business-calendar cache +
        // in-request memo are reused everywhere (including the per-row
        // deadlineStatus() calls in list views) instead of rebuilding.
        $this->app->singleton(\App\Services\BusinessCalendarFactory::class);
        $this->app->singleton(\App\Services\DocumentStatusService::class);
    }

    public function boot(): void
    {
        // Spanish (Mexico) locale for Carbon date formatting (spec §1).
        Carbon::setLocale('es');

        // Enforce HTTPS for all generated URLs in production (spec §9).
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Administrador bypasses every check.
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole(UserRole::Administrador->value) ? true : null;
        });

        // Restricted, read-only monitor ability (spec §5.11). The /monitor
        // route is gated on this; a Monitor-role display account holds the
        // matching Spatie permission and nothing else.
        Gate::define('ver-monitor', fn (User $user) => $user->can('ver-monitor'));

        // Policies
        Gate::policy(Department::class, DepartmentPolicy::class);

        // Workflow events → notifications (spec §5.9)
        Event::subscribe(WorkflowNotificationSubscriber::class);
    }
}
