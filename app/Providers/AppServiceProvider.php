<?php

namespace App\Providers;

use App\Models\RequestStatusLog;
use App\Models\User;
use App\Observers\RequestStatusLogObserver;
use App\Support\RolePermissions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();
        $this->configurePermissions();
        RequestStatusLog::observe(RequestStatusLogObserver::class);
    }

    /** Every back-office ability is a gate so routes, views and controllers share one matrix. */
    protected function configurePermissions(): void
    {
        foreach (RolePermissions::MATRIX as $ability => $roles) {
            Gate::define($ability, fn (User $user): bool => $user->is_active
                && in_array($user->role, $roles, true));
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
