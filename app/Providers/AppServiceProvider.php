<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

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

        // Aksi khusus Super Admin (lolos lewat Gate::before di atas, role lain selalu ditolak)
        Gate::define('data.reset', fn () => false);
        Gate::define('users.assign-role', fn () => false);

        $this->configureRateLimiting();

        // MAIL_MAILER=brevo: email (mis. lupa kata sandi) dikirim lewat API Brevo, bukan SMTP
        Mail::extend('brevo', fn () => (new BrevoTransportFactory)->create(
            new Dsn('brevo+api', 'default', config('services.brevo.key'))
        ));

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

    /**
     * Batas request agar server tidak kebanjiran (klik berulang, skrip, atau tebak password).
     */
    private function configureRateLimiting(): void
    {
        // Semua request pengubah data per user (atau per IP jika belum login)
        RateLimiter::for('writes', function (Request $request) {
            return $request->isMethodSafe()
                ? Limit::none()
                : Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Login: selain 5x per email (LoginRequest), dibatasi juga per IP agar tidak bisa menebak banyak akun
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(3)->by($request->ip()),
            Limit::perHour(10)->by($request->ip()),
        ]);
    }
}
