<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\RentalContract;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalContract>
 */
class RentalContractFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = now()->addDay()->startOfHour();
        $expectedReturnDate = $startDate->copy()->addDays(3);
        $subtotal = 7500.00;

        return [
            'contract_code' => 'RNT-'.now()->format('Ymd').'-'.strtoupper(fake()->unique()->bothify('????')),
            'customer_id' => Customer::factory(),
            'vehicle_id' => Vehicle::factory(),
            'processed_by_user_id' => User::factory(),
            'start_date' => $startDate,
            'expected_return_date' => $expectedReturnDate,
            'actual_return_date' => null,
            'pickup_odometer_km' => 15000,
            'rate_policy_type' => 'Standard Daily Rate',
            'subtotal_amount' => $subtotal,
            'discount_amount' => 0.00,
            'penalty_amount' => 0.00,
            'total_amount' => $subtotal,
            'status' => RentalContract::STATUS_PENDING,
            'cancellation_reason' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RentalContract::STATUS_ACTIVE,
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RentalContract::STATUS_RETURNED,
            'actual_return_date' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RentalContract::STATUS_COMPLETED,
            'actual_return_date' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RentalContract::STATUS_CANCELLED,
            'cancellation_reason' => 'Customer requested cancellation prior to pickup.',
        ]);
    }
}
