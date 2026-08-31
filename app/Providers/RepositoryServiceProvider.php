<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     *
     * @var array
     */
    public $bindings = [
        \App\Repositories\Contracts\BranchRepositoryInterface::class => \App\Repositories\Eloquent\BranchRepository::class,
        \App\Repositories\Contracts\CounterRepositoryInterface::class => \App\Repositories\Eloquent\CounterRepository::class,
        \App\Repositories\Contracts\VehicleTypeRepositoryInterface::class => \App\Repositories\Eloquent\VehicleTypeRepository::class,
        \App\Repositories\Contracts\TariffRepositoryInterface::class => \App\Repositories\Eloquent\TariffRepository::class,
        \App\Repositories\Contracts\CompanyRepositoryInterface::class => \App\Repositories\Eloquent\CompanyRepository::class,
        \App\Repositories\Contracts\VehicleRepositoryInterface::class => \App\Repositories\Eloquent\VehicleRepository::class,
        \App\Repositories\Contracts\UserRepositoryInterface::class => \App\Repositories\Eloquent\UserRepository::class,
        \App\Repositories\Contracts\RoleRepositoryInterface::class => \App\Repositories\Eloquent\RoleRepository::class,
        \App\Repositories\Contracts\BillingRepositoryInterface::class => \App\Repositories\Eloquent\BillingRepository::class,
        \App\Repositories\Contracts\PaymentRepositoryInterface::class => \App\Repositories\Eloquent\PaymentRepository::class,
        \App\Repositories\Contracts\DocumentUploadRepositoryContract::class => \App\Repositories\Eloquent\DocumentUploadRepository::class,
        \App\Repositories\Contracts\VehiclePaymentRepositoryInterface::class => \App\Repositories\Eloquent\VehiclePaymentRepository::class,
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        // Bindings array will automatically be registered
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
