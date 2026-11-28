<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('09#########'),
            'license_number' => strtoupper(fake()->unique()->bothify('N##-##-######')),
            'license_expiry' => now()->addYears(2)->toDateString(),
            'customer_type' => Customer::TYPE_REGULAR,
            'is_blacklisted' => false,
        ];
    }

    public function corporate(): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_type' => Customer::TYPE_CORPORATE,
        ]);
    }

    public function blacklisted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_blacklisted' => true,
        ]);
    }

    public function expiredLicense(): static
    {
        return $this->state(fn (array $attributes): array => [
            'license_expiry' => now()->subDays(10)->toDateString(),
        ]);
    }
}
