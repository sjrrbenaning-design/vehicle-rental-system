<?php

namespace App\Models;

use Database\Factories\ReturnInspectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Return inspection record capturing vehicle condition, odometer, fuel level,
 * and computed late/damage penalties upon rental return.
 */
class ReturnInspection extends Model
{
    /** @use HasFactory<ReturnInspectionFactory> */
    use HasFactory;

    public const FUEL_FULL = 'full';

    public const FUEL_THREE_QUARTERS = 'three_quarters';

    public const FUEL_HALF = 'half';

    public const FUEL_QUARTER = 'quarter';

    public const FUEL_EMPTY = 'empty';

    public const CONDITION_GOOD = 'good';

    public const CONDITION_MINOR_DAMAGE = 'minor_damage';

    public const CONDITION_MAJOR_DAMAGE = 'major_damage';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'rental_contract_id',
        'inspected_by_user_id',
        'return_odometer_km',
        'fuel_level',
        'condition_status',
        'damage_notes',
        'damage_fee',
        'late_hours',
        'late_fee',
        'inspected_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'return_odometer_km' => 'integer',
            'damage_fee' => 'decimal:2',
            'late_hours' => 'integer',
            'late_fee' => 'decimal:2',
            'inspected_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<RentalContract, $this>
     */
    public function rentalContract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'rental_contract_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by_user_id');
    }

    public function calculateTotalPenalty(): float
    {
        return round((float) $this->late_fee + (float) $this->damage_fee, 2);
    }

    public function requiresMaintenance(): bool
    {
        return $this->condition_status === self::CONDITION_MAJOR_DAMAGE;
    }

    /**
     * @return list<string>
     */
    public static function fuelLevels(): array
    {
        return [
            self::FUEL_FULL,
            self::FUEL_THREE_QUARTERS,
            self::FUEL_HALF,
            self::FUEL_QUARTER,
            self::FUEL_EMPTY,
        ];
    }

    /**
     * @return list<string>
     */
    public static function conditionStatuses(): array
    {
        return [
            self::CONDITION_GOOD,
            self::CONDITION_MINOR_DAMAGE,
            self::CONDITION_MAJOR_DAMAGE,
        ];
    }
}
