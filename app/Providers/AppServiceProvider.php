<?php

namespace App\Providers;

use App\Domain\Pricing\RatePolicyFactory;
use App\Domain\Reports\FleetUtilizationReportGenerator;
use App\Models\Customer;
use App\Models\RentalContract;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Policies\CustomerPolicy;
use App\Policies\RentalContractPolicy;
use App\Policies\UserPolicy;
use App\Policies\VehicleCategoryPolicy;
use App\Policies\VehiclePolicy;
use App\Services\RentalService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FleetUtilizationReportGenerator::class);
        $this->app->singleton(RatePolicyFactory::class);
        $this->app->singleton(RentalService::class);
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(VehicleCategory::class, VehicleCategoryPolicy::class);
        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(RentalContract::class, RentalContractPolicy::class);

        Gate::define('view-reports', fn (User $user): bool => $user->isActive() && ($user->isAdmin() || $user->isStaff()));
    }
}
