<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Customer entity encapsulating driver's license, blacklist, and balance
 * eligibility rules required prior to vehicle rental booking or checkout.
 */
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    public const TYPE_REGULAR = 'regular';

    public const TYPE_CORPORATE = 'corporate';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'license_number',
        'license_expiry',
        'customer_type',
        'is_blacklisted',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'license_expiry' => 'date',
            'is_blacklisted' => 'boolean',
        ];
    }

    /**
     * @return HasMany<RentalContract, $this>
     */
    public function rentalContracts(): HasMany
    {
        return $this->hasMany(RentalContract::class, 'customer_id');
    }

    /**
     * @return HasMany<RentalContract, $this>
     */
    public function returnedContracts(): HasMany
    {
        return $this->hasMany(RentalContract::class, 'customer_id')
            ->where('status', RentalContract::STATUS_RETURNED);
    }

    public function isCorporate(): bool
    {
        return $this->customer_type === self::TYPE_CORPORATE;
    }

    public function hasValidLicense(?CarbonInterface $asOfDate = null): bool
    {
        if ($this->license_expiry === null) {
            return false;
        }

        $checkDate = ($asOfDate ?? now())->copy()->startOfDay();

        return $this->license_expiry->copy()->endOfDay()->gte($checkDate);
    }

    public function hasUnpaidBalance(): bool
    {
        $returnedContracts = $this->relationLoaded('returnedContracts')
            ? $this->returnedContracts
            : $this->returnedContracts()->with('payments')->get();

        foreach ($returnedContracts as $contract) {
            if ($contract->getRemainingBalance() > 0.009) {
                return true;
            }
        }

        return false;
    }

    public function isEligibleToRent(?CarbonInterface $asOfDate = null): bool
    {
        return $this->getIneligibilityReason($asOfDate) === null;
    }

    public function getIneligibilityReason(?CarbonInterface $asOfDate = null): ?string
    {
        if ($this->is_blacklisted) {
            return sprintf('Customer %s is blacklisted and cannot rent a vehicle.', $this->full_name);
        }

        if (! $this->hasValidLicense($asOfDate)) {
            return sprintf(
                'Customer %s has an expired driver\'s license (%s).',
                $this->full_name,
                $this->license_expiry?->toDateString() ?? 'missing',
            );
        }

        if ($this->hasUnpaidBalance()) {
            return sprintf('Customer %s has an unpaid balance on a returned rental contract.', $this->full_name);
        }

        return null;
    }

    public function blacklist(): void
    {
        $this->is_blacklisted = true;
    }

    public function unblacklist(): void
    {
        $this->is_blacklisted = false;
    }

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_REGULAR,
            self::TYPE_CORPORATE,
        ];
    }
}
