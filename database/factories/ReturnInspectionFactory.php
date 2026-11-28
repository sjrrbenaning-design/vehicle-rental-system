<?php

namespace Database\Factories;

use App\Models\RentalContract;
use App\Models\ReturnInspection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturnInspection>
 */
class ReturnInspectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rental_contract_id' => RentalContract::factory()->returned(),
            'inspected_by_user_id' => User::factory(),
            'return_odometer_km' => 15250,
            'fuel_level' => ReturnInspection::FUEL_FULL,
            'condition_status' => ReturnInspection::CONDITION_GOOD,
            'damage_notes' => null,
            'damage_fee' => 0.00,
            'late_hours' => 0,
            'late_fee' => 0.00,
            'inspected_at' => now(),
        ];
    }

    public function majorDamage(float $damageFee = 5000.00): static
    {
        return $this->state(fn (array $attributes): array => [
            'condition_status' => ReturnInspection::CONDITION_MAJOR_DAMAGE,
            'damage_notes' => 'Front bumper dent and headlight assembly crack requiring workshop repair.',
            'damage_fee' => $damageFee,
        ]);
    }
}
