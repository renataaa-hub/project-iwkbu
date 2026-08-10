<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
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
        /**
         * Super Admin mendapat akses ke semua permission.
         */
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });

        // Register Global Observers
        $modelsToAudit = [
            \App\Models\Company::class,
            \App\Models\Vehicle::class,
            \App\Models\Tariff::class,
            \App\Models\Branch::class,
            \App\Models\Counter::class,
            \App\Models\VehicleType::class,
            \App\Models\User::class,
            \App\Models\Setting::class,
        ];

        foreach ($modelsToAudit as $model) {
            $model::observe(\App\Observers\ModelAuditObserver::class);
        }

        \App\Models\Billing::observe(\App\Observers\BillingObserver::class);
        \App\Models\Payment::observe(\App\Observers\PaymentObserver::class);
        \App\Models\DocumentUpload::observe(\App\Observers\DocumentUploadObserver::class);
    }
}
