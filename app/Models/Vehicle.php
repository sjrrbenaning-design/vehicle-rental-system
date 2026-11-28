<?php

namespace App\Models;

use App\Domain\Exceptions\DomainRuleException;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fleet vehicle entity demonstrating Encapsulation through controlled
 * status transitions and monotonic odometer invariants.
 */
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_RENTED = 'rented';

    public const STATUS_MAINTENANCE = 'maintenance';

    public const STATUS_RETIRED = 'retired';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'plate_number',
        'brand',
        'model',
        'year',
        'daily_rate',
        'odometer_km',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'daily_rate' => 'decimal:2',
            'odometer_km' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<VehicleCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class, 'category_id');
    }

    /**
     * @return HasMany<RentalContract, $this>
     */
    public function rentalContracts(): HasMany
    {
        return $this->hasMany(RentalContract::class, 'vehicle_id');
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public function markAsRented(): void
    {
        if (! $this->isAvailable()) {
            throw new DomainRuleException(
                sprintf('Vehicle %s cannot be rented because its status is "%s".', $this->plate_number, $this->status)
            );
        }

        $this->status = self::STATUS_RENTED;
    }

    public function markAsAvailable(): void
    {
        if ($this->status === self::STATUS_RETIRED) {
            throw new DomainRuleException(
                sprintf('Retired vehicle %s cannot be returned to active fleet availability.', $this->plate_number)
            );
        }

        $this->status = self::STATUS_AVAILABLE;
    }

    public function markUnderMaintenance(): void
    {
        if ($this->status === self::STATUS_RENTED) {
            throw new DomainRuleException(
                sprintf('Vehicle %s cannot be placed under maintenance while currently rented.', $this->plate_number)
            );
        }

        $this->status = self::STATUS_MAINTENANCE;
    }

    public function retire(): void
    {
        if ($this->status === self::STATUS_RENTED) {
            throw new DomainRuleException(
                sprintf('Vehicle %s cannot be retired while currently rented.', $this->plate_number)
            );
        }

        $this->status = self::STATUS_RETIRED;
    }

    public function updateOdometer(int $newReading): void
    {
        if ($newReading < 0) {
            throw new DomainRuleException('Odometer reading cannot be negative.');
        }

        if ($newReading < (int) $this->odometer_km) {
            throw new DomainRuleException(
                sprintf(
                    'New odometer reading (%d km) cannot be lower than current reading (%d km).',
                    $newReading,
                    (int) $this->odometer_km
                )
            );
        }

        $this->odometer_km = $newReading;
    }

    public function getDailyRate(): float
    {
        $rate = (float) $this->daily_rate;

        if ($rate <= 0 && ($this->relationLoaded('category') || $this->category_id !== null)) {
            $category = $this->category;

            if ($category !== null) {
                $rate = (float) $category->default_daily_rate;
            }
        }

        if ($rate <= 0) {
            throw new DomainRuleException('Vehicle daily rate must be greater than zero.');
        }

        return $rate;
    }

    public function getDisplayNameAttribute(): string
    {
        return sprintf('%d %s %s (%s)', $this->year, $this->brand, $this->model, $this->plate_number);
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_AVAILABLE,
            self::STATUS_RENTED,
            self::STATUS_MAINTENANCE,
            self::STATUS_RETIRED,
        ];
    }
}
