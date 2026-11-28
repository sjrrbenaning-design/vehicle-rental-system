<?php

namespace Database\Factories;

use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => VehicleCategory::factory(),
            'plate_number' => strtoupper(fake()->unique()->bothify('???-####')),
            'brand' => fake()->randomElement(['Toyota', 'Honda', 'Mitsubishi', 'Nissan', 'Ford', 'Hyundai']),
            'model' => fake()->randomElement(['Vios', 'Innova', 'Fortuner', 'Civic', 'Montero Sport', 'Hiace', 'Ranger']),
            'year' => fake()->numberBetween(2020, 2026),
            'daily_rate' => fake()->randomFloat(2, 1800, 5500),
            'odometer_km' => fake()->numberBetween(5000, 65000),
            'status' => Vehicle::STATUS_AVAILABLE,
        ];
    }

    public function rented(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Vehicle::STATUS_RENTED,
        ]);
    }

    public function maintenance(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Vehicle::STATUS_MAINTENANCE,
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Vehicle::STATUS_RETIRED,
        ]);
    }
}
