<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => 'contract.created',
            'entity_type' => 'RentalContract',
            'entity_id' => 1,
            'old_values' => null,
            'new_values' => ['status' => 'pending'],
            'created_at' => now(),
        ];
    }
}
