<?php

namespace App\Providers;

use App\Enums\DefectStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\DefectReport;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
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
        // Reverse Proxy (TRUSTED_PROXIES), Werte nur aus der Konfiguration lesen
        $proxies = self::trustedProxies(config('app.trusted_proxies'));
        if ($proxies !== null) {
            TrustProxies::at($proxies);
        }

        // Zähler-Badges der Navigation: je Zähler eine Query, nur für die betroffene Rolle
        View::composer('layouts.navigation', function ($view) {
            /** @var User|null $user */
            $user = Auth::user();

            $view->with('navCounts', [
                'warehouse' => $user?->hasRole(UserRole::Lager, UserRole::Admin)
                    ? Loan::where('status', LoanStatus::Angefragt)->count()
                    : null,
                'defects' => $user?->hasRole(UserRole::Pruefer, UserRole::Admin)
                    ? DefectReport::where('status', DefectStatus::Offen)->count()
                    : null,
            ]);
        });
    }

    /**
     * "*" → alle Proxys, "10.0.0.1, 10.0.0.0/24" → Liste, leer → null (keinem vertrauen).
     *
     * @return string|list<string>|null
     */
    public static function trustedProxies(?string $value): string|array|null
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if ($value === '*') {
            return '*';
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
