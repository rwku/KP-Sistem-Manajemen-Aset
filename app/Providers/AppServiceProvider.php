<?php

namespace App\Providers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        if (app()->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::before(function ($user, string $ability, array $arguments = []): ?bool {
            if (
                $ability === 'delete'
                && isset($arguments[0])
                && $arguments[0] instanceof User
                && $user instanceof User
                && $arguments[0]->id === $user->id
            ) {
                return false;
            }

            if (
                $ability === 'delete'
                && isset($arguments[0])
                && $arguments[0] instanceof Role
                && in_array($arguments[0]->name, ['Super Admin', 'Admin'], true)
            ) {
                return false;
            }

            if ($user instanceof User && $user->isSuperAdmin()) {
                return true;
            }

            return null;
        });
    }
}
