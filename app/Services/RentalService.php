<?php

namespace App\Services;

use App\Domain\Exceptions\DomainRuleException;
use App\Domain\Pricing\RatePolicyFactory;
use App\Models\Customer;
use App\Models\RentalContract;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orchestrates rental contract creation, pricing resolution, vehicle checkout,
 * and controlled cancellation inside database transactions.
 */
class RentalService
{
    public function __construct(
        private readonly RatePolicyFactory $ratePolicyFactory,
    ) {}

    public function calculateRentalDays(CarbonInterface $startDate, CarbonInterface $expectedReturnDate): int
    {
        if ($expectedReturnDate->lte($startDate)) {
            throw new DomainRuleException('Expected return date must be after the rental start date.');
        }

        $minutes = (int) $startDate->diffInMinutes($expectedReturnDate, false);

        return max(1, (int) ceil($minutes / 1440));
    }

    public function hasOverlappingContract(
        Vehicle $vehicle,
        CarbonInterface $startDate,
        CarbonInterface $expectedReturnDate,
        ?int $ignoreContractId = null,
    ): bool {
        return RentalContract::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereIn('status', [RentalContract::STATUS_PENDING, RentalContract::STATUS_ACTIVE])
            ->when($ignoreContractId !== null, fn ($query) => $query->where('id', '!=', $ignoreContractId))
            ->where('start_date', '<', $expectedReturnDate)
            ->where('expected_return_date', '>', $startDate)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createContract(Customer $customer, Vehicle $vehicle, array $data, User $actor): RentalContract
    {
        $startDate = Carbon::parse((string) $data['start_date']);
        $expectedReturnDate = Carbon::parse((string) $data['expected_return_date']);

        return DB::transaction(function () use ($customer, $vehicle, $data, $actor, $startDate, $expectedReturnDate): RentalContract {
            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            /** @var Vehicle $lockedVehicle */
            $lockedVehicle = Vehicle::query()->with('category')->lockForUpdate()->findOrFail($vehicle->id);

            if (! $actor->isActive()) {
                throw new DomainRuleException('Inactive user accounts cannot create rental contracts.');
            }

            $rentalDays = $this->calculateRentalDays($startDate, $expectedReturnDate);

            $ineligibilityReason = $lockedCustomer->getIneligibilityReason($startDate);
            if ($ineligibilityReason !== null) {
                throw new DomainRuleException($ineligibilityReason);
            }

            if (! $lockedVehicle->isAvailable()) {
                throw new DomainRuleException(
                    sprintf('Vehicle %s is not available for rental (current status: "%s").', $lockedVehicle->plate_number, $lockedVehicle->status)
                );
            }

            if ($this->hasOverlappingContract($lockedVehicle, $startDate, $expectedReturnDate)) {
                throw new DomainRuleException(
                    sprintf('Vehicle %s already has an overlapping pending or active booking for the selected dates.', $lockedVehicle->plate_number)
                );
            }

            $policy = $this->ratePolicyFactory->resolve(
                $lockedCustomer,
                $lockedVehicle,
                $rentalDays,
                isset($data['rate_policy_type']) ? (string) $data['rate_policy_type'] : null,
            );

            $subtotal = $policy->calculateSubtotal();
            $discount = $policy->calculateDiscount();
            $total = $policy->calculateTotal();

            return RentalContract::query()->create([
                'contract_code' => $this->generateContractCode(),
                'customer_id' => $lockedCustomer->id,
                'vehicle_id' => $lockedVehicle->id,
                'processed_by_user_id' => $actor->id,
                'start_date' => $startDate,
                'expected_return_date' => $expectedReturnDate,
                'pickup_odometer_km' => (int) $lockedVehicle->odometer_km,
                'rate_policy_type' => $policy->getPolicyName(),
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discount,
                'penalty_amount' => 0.00,
                'total_amount' => $total,
                'status' => RentalContract::STATUS_PENDING,
            ]);
        });
    }

    public function checkoutVehicle(RentalContract $contract, User $actor, ?int $pickupOdometer = null): RentalContract
    {
        return DB::transaction(function () use ($contract, $actor, $pickupOdometer): RentalContract {
            /** @var RentalContract $lockedContract */
            $lockedContract = RentalContract::query()->lockForUpdate()->findOrFail($contract->id);
            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($lockedContract->customer_id);
            /** @var Vehicle $lockedVehicle */
            $lockedVehicle = Vehicle::query()->lockForUpdate()->findOrFail($lockedContract->vehicle_id);

            if (! $actor->isActive()) {
                throw new DomainRuleException('Inactive user accounts cannot check out vehicles.');
            }

            $ineligibilityReason = $lockedCustomer->getIneligibilityReason();
            if ($ineligibilityReason !== null) {
                throw new DomainRuleException($ineligibilityReason);
            }

            if ($pickupOdometer !== null) {
                $lockedVehicle->updateOdometer($pickupOdometer);
            }

            $lockedContract->activate((int) $lockedVehicle->odometer_km);
            $lockedVehicle->markAsRented();

            $lockedVehicle->save();
            $lockedContract->save();

            return $lockedContract->fresh(['customer', 'vehicle', 'processedBy']) ?? $lockedContract;
        });
    }

    public function cancelContract(RentalContract $contract, string $reason, User $actor): RentalContract
    {
        return DB::transaction(function () use ($contract, $reason, $actor): RentalContract {
            /** @var RentalContract $lockedContract */
            $lockedContract = RentalContract::query()->lockForUpdate()->findOrFail($contract->id);

            if (! $actor->isActive()) {
                throw new DomainRuleException('Inactive user accounts cannot cancel rental contracts.');
            }

            $lockedContract->cancel($reason);
            $lockedContract->save();

            return $lockedContract->fresh(['customer', 'vehicle', 'processedBy']) ?? $lockedContract;
        });
    }

    private function generateContractCode(): string
    {
        do {
            $code = 'RNT-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (RentalContract::query()->where('contract_code', $code)->exists());

        return $code;
    }
}
