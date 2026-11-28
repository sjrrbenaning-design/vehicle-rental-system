<?php

namespace App\Providers;

use App\Domain\Payments\BankTransferPaymentProcessor;
use App\Domain\Payments\CardPaymentProcessor;
use App\Domain\Payments\CashPaymentProcessor;
use App\Domain\Pricing\RatePolicyFactory;
use App\Domain\Reports\FleetUtilizationReportGenerator;
use App\Domain\Reports\RevenueReportGenerator;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Policies\AuditLogPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\RentalContractPolicy;
use App\Policies\UserPolicy;
use App\Policies\VehicleCategoryPolicy;
use App\Policies\VehiclePolicy;
use App\Services\AuditService;
use App\Services\PaymentService;
use App\Services\RentalService;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AuditService::class);
        $this->app->singleton(FleetUtilizationReportGenerator::class);
        $this->app->singleton(RevenueReportGenerator::class);
        $this->app->singleton(RatePolicyFactory::class);
        $this->app->singleton(RentalService::class);

        $this->app->singleton(CashPaymentProcessor::class);
        $this->app->singleton(BankTransferPaymentProcessor::class);
        $this->app->singleton(CardPaymentProcessor::class);

        $this->app->singleton(PaymentService::class, function (Application $app): PaymentService {
            return new PaymentService(
                $app->make(AuditService::class),
                [
                    $app->make(CashPaymentProcessor::class),
                    $app->make(BankTransferPaymentProcessor::class),
                    $app->make(CardPaymentProcessor::class),
                ],
            );
        });
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(VehicleCategory::class, VehicleCategoryPolicy::class);
        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(RentalContract::class, RentalContractPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        Gate::define('view-reports', fn (User $user): bool => $user->isActive() && ($user->isAdmin() || $user->isStaff()));
    }
}
