<?php

namespace App\Providers;

use App\Domain\Reports\FleetUtilizationReportGenerator;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Policies\UserPolicy;
use App\Policies\VehicleCategoryPolicy;
use App\Policies\VehiclePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FleetUtilizationReportGenerator::class);
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(VehicleCategory::class, VehicleCategoryPolicy::class);
        Gate::policy(Vehicle::class, VehiclePolicy::class);

        Gate::define('view-reports', fn (User $user): bool => $user->isActive() && ($user->isAdmin() || $user->isStaff()));
    }
}
