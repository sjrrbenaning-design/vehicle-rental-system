<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rental_contract_id' => RentalContract::factory(),
            'recorded_by_user_id' => User::factory(),
            'amount' => 2500.00,
            'payment_method' => Payment::METHOD_CASH,
            'reference_number' => 'CASH-'.now()->format('YmdHis').'-'.strtoupper(fake()->bothify('????')),
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
        ];
    }
}
