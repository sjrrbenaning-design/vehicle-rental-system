<?php

namespace App\Models;

use App\Domain\Exceptions\DomainRuleException;
use Carbon\CarbonInterface;
use Database\Factories\RentalContractFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Rental contract aggregate managing lifecycle state transitions
 * (Pending -> Active -> Returned -> Completed, or Pending -> Cancelled).
 */
class RentalContract extends Model
{
    /** @use HasFactory<RentalContractFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'contract_code',
        'customer_id',
        'vehicle_id',
        'processed_by_user_id',
        'start_date',
        'expected_return_date',
        'actual_return_date',
        'pickup_odometer_km',
        'rate_policy_type',
        'subtotal_amount',
        'discount_amount',
        'penalty_amount',
        'total_amount',
        'status',
        'cancellation_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'expected_return_date' => 'datetime',
            'actual_return_date' => 'datetime',
            'pickup_odometer_km' => 'integer',
            'subtotal_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'penalty_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by_user_id');
    }

    /**
     * @return HasOne<ReturnInspection, $this>
     */
    public function returnInspection(): HasOne
    {
        return $this->hasOne(ReturnInspection::class, 'rental_contract_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'rental_contract_id');
    }

    public function activate(int $pickupOdometer): void
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new DomainRuleException(
                sprintf('Contract %s cannot be checked out because its status is "%s".', $this->contract_code, $this->status)
            );
        }

        if ($pickupOdometer < 0) {
            throw new DomainRuleException('Pickup odometer reading cannot be negative.');
        }

        $this->pickup_odometer_km = $pickupOdometer;
        $this->status = self::STATUS_ACTIVE;
    }

    public function recordReturn(CarbonInterface $returnDate, float $penaltyAmount): void
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            throw new DomainRuleException(
                sprintf('Contract %s cannot be returned because its status is "%s".', $this->contract_code, $this->status)
            );
        }

        if ($penaltyAmount < 0) {
            throw new DomainRuleException('Penalty amount cannot be negative.');
        }

        $baseTotal = max(0.0, (float) $this->subtotal_amount - (float) $this->discount_amount);

        $this->actual_return_date = $returnDate;
        $this->penalty_amount = round($penaltyAmount, 2);
        $this->total_amount = round($baseTotal + $this->penalty_amount, 2);
        $this->status = self::STATUS_RETURNED;
    }

    public function markCompleted(): void
    {
        if ($this->status !== self::STATUS_RETURNED) {
            throw new DomainRuleException(
                sprintf('Contract %s cannot be marked completed because its status is "%s".', $this->contract_code, $this->status)
            );
        }

        if ($this->getRemainingBalance() > 0.009) {
            throw new DomainRuleException(
                sprintf('Contract %s still has an unpaid balance of PHP %.2f.', $this->contract_code, $this->getRemainingBalance())
            );
        }

        $this->status = self::STATUS_COMPLETED;
    }

    public function cancel(string $reason): void
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new DomainRuleException(
                sprintf('Contract %s cannot be cancelled because its status is "%s". Only pending contracts may be cancelled.', $this->contract_code, $this->status)
            );
        }

        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw new DomainRuleException('A cancellation reason is required.');
        }

        $this->cancellation_reason = $trimmedReason;
        $this->status = self::STATUS_CANCELLED;
    }

    public function getRentalDays(): int
    {
        if ($this->start_date === null || $this->expected_return_date === null) {
            return 1;
        }

        $minutes = (int) $this->start_date->diffInMinutes($this->expected_return_date, false);

        return max(1, (int) ceil($minutes / 1440));
    }

    public function getPaidAmount(): float
    {
        if ($this->id === null) {
            return 0.0;
        }

        if ($this->relationLoaded('payments')) {
            return round((float) $this->payments
                ->where('status', Payment::STATUS_PAID)
                ->sum('amount'), 2);
        }

        return round((float) Payment::query()
            ->where('rental_contract_id', $this->id)
            ->where('status', Payment::STATUS_PAID)
            ->sum('amount'), 2);
    }

    public function getRemainingBalance(): float
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return 0.0;
        }

        return max(0.0, round((float) $this->total_amount - $this->getPaidAmount(), 2));
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_ACTIVE,
            self::STATUS_RETURNED,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }
}
