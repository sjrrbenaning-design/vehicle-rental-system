<?php

namespace Database\Factories;

use App\Models\VehicleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleCategory>
 */
class VehicleCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Economy Sedan', 'Compact SUV', 'Passenger Van', 'Pickup Truck', 'Luxury Sedan', 'Hatchback', 'Crossover']).' '.strtoupper(fake()->unique()->bothify('##??')),
            'description' => fake()->sentence(),
            'default_daily_rate' => fake()->randomFloat(2, 1500, 6500),
            'late_fee_per_hour' => fake()->randomFloat(2, 100, 400),
        ];
    }
}
