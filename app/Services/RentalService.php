<?php

namespace App\Services;

use App\Domain\Exceptions\DomainRuleException;
use App\Domain\Pricing\RatePolicyFactory;
use App\Models\Customer;
use App\Models\RentalContract;
use App\Models\ReturnInspection;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orchestrates rental contract creation, pricing resolution, vehicle checkout,
 * return inspection with penalty computation, and controlled cancellation inside transactions.
 */
class RentalService
{
    public function __construct(
        private readonly RatePolicyFactory $ratePolicyFactory,
        private readonly AuditService $auditService,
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

            $ineligibilityReason = $lockedCustomer->getIneligibilityReason($expectedReturnDate);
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

            $contract = RentalContract::query()->create([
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

            $this->auditService->log(
                $actor,
                'contract.created',
                'RentalContract',
                $contract->id,
                null,
                [
                    'contract_code' => $contract->contract_code,
                    'customer_id' => $lockedCustomer->id,
                    'vehicle_id' => $lockedVehicle->id,
                    'rate_policy_type' => $contract->rate_policy_type,
                    'total_amount' => (float) $contract->total_amount,
                    'status' => $contract->status,
                ],
            );

            return $contract;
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

            $ineligibilityReason = $lockedCustomer->getIneligibilityReason($lockedContract->expected_return_date);
            if ($ineligibilityReason !== null) {
                throw new DomainRuleException($ineligibilityReason);
            }

            $effectiveCheckoutStart = $lockedContract->start_date !== null && $lockedContract->start_date->lt(now())
                ? $lockedContract->start_date
                : now();

            if (
                $lockedContract->expected_return_date !== null
                && $this->hasOverlappingContract(
                    $lockedVehicle,
                    $effectiveCheckoutStart,
                    $lockedContract->expected_return_date,
                    $lockedContract->id,
                )
            ) {
                throw new DomainRuleException(
                    sprintf('Vehicle %s has a conflicting pending or active booking that overlaps checking out contract %s now.', $lockedVehicle->plate_number, $lockedContract->contract_code)
                );
            }

            $oldContractStatus = $lockedContract->status;
            $oldVehicleStatus = $lockedVehicle->status;
            $oldOdometer = (int) $lockedVehicle->odometer_km;

            if ($pickupOdometer !== null) {
                $lockedVehicle->updateOdometer($pickupOdometer);
            }

            $lockedContract->activate((int) $lockedVehicle->odometer_km);
            $lockedVehicle->markAsRented();

            $lockedVehicle->save();
            $lockedContract->save();

            $this->auditService->log(
                $actor,
                'contract.checked_out',
                'RentalContract',
                $lockedContract->id,
                ['status' => $oldContractStatus],
                [
                    'contract_code' => $lockedContract->contract_code,
                    'status' => $lockedContract->status,
                    'pickup_odometer_km' => (int) $lockedContract->pickup_odometer_km,
                ],
            );

            $this->auditService->log(
                $actor,
                'vehicle.status_changed',
                'Vehicle',
                $lockedVehicle->id,
                ['status' => $oldVehicleStatus, 'odometer_km' => $oldOdometer],
                [
                    'plate_number' => $lockedVehicle->plate_number,
                    'status' => $lockedVehicle->status,
                    'odometer_km' => (int) $lockedVehicle->odometer_km,
                ],
            );

            return $lockedContract->fresh(['customer', 'vehicle', 'processedBy']) ?? $lockedContract;
        });
    }

    /**
     * @param  array<string, mixed>  $inspectionData
     */
    public function processReturn(RentalContract $contract, array $inspectionData, User $actor): ReturnInspection
    {
        $actualReturnDate = Carbon::parse((string) ($inspectionData['actual_return_date'] ?? now()));
        $returnOdometer = (int) ($inspectionData['return_odometer_km'] ?? -1);
        $fuelLevel = (string) ($inspectionData['fuel_level'] ?? '');
        $conditionStatus = (string) ($inspectionData['condition_status'] ?? '');
        $damageFee = round((float) ($inspectionData['damage_fee'] ?? 0), 2);
        $damageNotes = isset($inspectionData['damage_notes']) ? trim((string) $inspectionData['damage_notes']) : null;

        return DB::transaction(function () use (
            $contract,
            $actor,
            $actualReturnDate,
            $returnOdometer,
            $fuelLevel,
            $conditionStatus,
            $damageFee,
            $damageNotes,
        ): ReturnInspection {
            /** @var RentalContract $lockedContract */
            $lockedContract = RentalContract::query()->lockForUpdate()->findOrFail($contract->id);
            /** @var Vehicle $lockedVehicle */
            $lockedVehicle = Vehicle::query()->with('category')->lockForUpdate()->findOrFail($lockedContract->vehicle_id);

            if (! $actor->isActive()) {
                throw new DomainRuleException('Inactive user accounts cannot process vehicle returns.');
            }

            if ($lockedContract->status !== RentalContract::STATUS_ACTIVE) {
                throw new DomainRuleException(
                    sprintf('Contract %s cannot be returned because its status is "%s".', $lockedContract->contract_code, $lockedContract->status)
                );
            }

            if ($lockedContract->returnInspection()->exists()) {
                throw new DomainRuleException(
                    sprintf('Contract %s already has a recorded return inspection.', $lockedContract->contract_code)
                );
            }

            if ($lockedContract->start_date !== null && $actualReturnDate->lt($lockedContract->start_date)) {
                throw new DomainRuleException('Actual return date cannot be earlier than the contract start date.');
            }

            if (! in_array($fuelLevel, ReturnInspection::fuelLevels(), true)) {
                throw new DomainRuleException('Invalid fuel level specified for return inspection.');
            }

            if (! in_array($conditionStatus, ReturnInspection::conditionStatuses(), true)) {
                throw new DomainRuleException('Invalid vehicle condition status specified for return inspection.');
            }

            if ($damageFee < 0) {
                throw new DomainRuleException('Damage fee cannot be negative.');
            }

            if ($returnOdometer < (int) $lockedContract->pickup_odometer_km) {
                throw new DomainRuleException(
                    sprintf(
                        'Return odometer reading (%d km) cannot be lower than pickup odometer reading (%d km).',
                        $returnOdometer,
                        (int) $lockedContract->pickup_odometer_km,
                    )
                );
            }

            $oldVehicleStatus = $lockedVehicle->status;
            $oldVehicleOdometer = (int) $lockedVehicle->odometer_km;
            $lockedVehicle->updateOdometer($returnOdometer);

            $lateHours = 0;
            if ($lockedContract->expected_return_date !== null && $actualReturnDate->gt($lockedContract->expected_return_date)) {
                $lateMinutes = (int) $lockedContract->expected_return_date->diffInMinutes($actualReturnDate, false);
                $lateHours = max(1, (int) ceil($lateMinutes / 60));
            }

            $lateFeePerHour = (float) ($lockedVehicle->category?->late_fee_per_hour ?? 0);
            $lateFee = round($lateHours * $lateFeePerHour, 2);

            $inspection = ReturnInspection::query()->create([
                'rental_contract_id' => $lockedContract->id,
                'inspected_by_user_id' => $actor->id,
                'return_odometer_km' => $returnOdometer,
                'fuel_level' => $fuelLevel,
                'condition_status' => $conditionStatus,
                'damage_notes' => $damageNotes !== '' ? $damageNotes : null,
                'damage_fee' => $damageFee,
                'late_hours' => $lateHours,
                'late_fee' => $lateFee,
                'inspected_at' => $actualReturnDate,
            ]);

            $totalPenalty = $inspection->calculateTotalPenalty();
            $oldContractStatus = $lockedContract->status;
            $lockedContract->recordReturn($actualReturnDate, $totalPenalty);

            // Release vehicle from active rental first, then move to maintenance if major damage was found.
            $lockedVehicle->markAsAvailable();
            if ($inspection->requiresMaintenance()) {
                $lockedVehicle->markUnderMaintenance();
            }

            $lockedVehicle->save();

            if ($lockedContract->getRemainingBalance() <= 0.009) {
                $lockedContract->markCompleted();
            }

            $lockedContract->save();

            $this->auditService->log(
                $actor,
                'return_inspection.recorded',
                'ReturnInspection',
                $inspection->id,
                null,
                [
                    'contract_code' => $lockedContract->contract_code,
                    'return_odometer_km' => $returnOdometer,
                    'fuel_level' => $fuelLevel,
                    'condition_status' => $conditionStatus,
                    'late_hours' => $lateHours,
                    'late_fee' => $lateFee,
                    'damage_fee' => $damageFee,
                    'total_penalty' => $totalPenalty,
                ],
            );

            $this->auditService->log(
                $actor,
                'contract.returned',
                'RentalContract',
                $lockedContract->id,
                ['status' => $oldContractStatus],
                [
                    'contract_code' => $lockedContract->contract_code,
                    'status' => $lockedContract->status,
                    'penalty_amount' => (float) $lockedContract->penalty_amount,
                    'total_amount' => (float) $lockedContract->total_amount,
                ],
            );

            $this->auditService->log(
                $actor,
                'vehicle.status_changed',
                'Vehicle',
                $lockedVehicle->id,
                ['status' => $oldVehicleStatus, 'odometer_km' => $oldVehicleOdometer],
                [
                    'plate_number' => $lockedVehicle->plate_number,
                    'status' => $lockedVehicle->status,
                    'odometer_km' => (int) $lockedVehicle->odometer_km,
                ],
            );

            return $inspection->fresh(['rentalContract', 'inspectedBy']) ?? $inspection;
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

            if ($lockedContract->getPaidAmount() > 0.009) {
                throw new DomainRuleException(
                    sprintf('Contract %s has recorded payments and cannot be cancelled until existing payments are refunded.', $lockedContract->contract_code)
                );
            }

            $oldStatus = $lockedContract->status;
            $lockedContract->cancel($reason);
            $lockedContract->save();

            $this->auditService->log(
                $actor,
                'contract.cancelled',
                'RentalContract',
                $lockedContract->id,
                ['status' => $oldStatus],
                [
                    'contract_code' => $lockedContract->contract_code,
                    'status' => $lockedContract->status,
                    'cancellation_reason' => $lockedContract->cancellation_reason,
                ],
            );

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
