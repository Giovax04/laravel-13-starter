<?php

namespace App\Providers;

use App\Enums\SystemModule;
use App\Models\Company;
use App\Support\BranchContext;
use App\Support\PrivilegeGuard;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Blade;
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
        $this->app->scoped(BranchContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $trustedProxies = config('app.trusted_proxies');

        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            TrustProxies::at($trustedProxies);
        }

        Password::defaults(function (): Password {
            if (app()->environment(['local', 'testing'])) {
                return Password::min(8);
            }

            return Password::min(12)
                ->mixedCase()
                ->numbers()
                ->uncompromised();
        });

        Gate::before(function ($user, string $ability): ?bool {
            return $user->hasRole(PrivilegeGuard::SUPERADMIN_ROLE) ? true : null;
        });

        Blade::if('module', static function (SystemModule|string $module): bool {
            return Company::isModuleActive($module);
        });
    }
}
