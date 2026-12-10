<?php

namespace App\Providers;

use App\Enums\DefectStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\DefectReport;
use App\Models\Loan;
use App\Models\User;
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
}
