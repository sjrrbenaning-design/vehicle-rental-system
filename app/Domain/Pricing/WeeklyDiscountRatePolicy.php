<?php

namespace App\Domain\Pricing;

use App\Domain\Exceptions\DomainRuleException;

/**
 * Weekly discount rate policy applying a percentage discount for rentals of 7+ days.
 */
class WeeklyDiscountRatePolicy extends RentalRatePolicy
{
    public const CODE = 'weekly_discount';

    public const DEFAULT_DISCOUNT_PERCENT = 10.0;

    public const MINIMUM_DAYS = 7;

    private float $discountPercent;

    public function __construct(
        float $dailyRate,
        int $rentalDays,
        float $discountPercent = self::DEFAULT_DISCOUNT_PERCENT,
    ) {
        parent::__construct($dailyRate, $rentalDays);

        if ($discountPercent <= 0 || $discountPercent > 100) {
            throw new DomainRuleException('Weekly discount percentage must be between 0 and 100.');
        }

        $this->discountPercent = $discountPercent;
    }

    public function getDiscountPercent(): float
    {
        return $this->discountPercent;
    }

    public function calculateDiscount(): float
    {
        if ($this->rentalDays < self::MINIMUM_DAYS) {
            return 0.0;
        }

        return round($this->calculateSubtotal() * ($this->discountPercent / 100), 2);
    }

    public function getPolicyName(): string
    {
        return sprintf('Weekly Discount Rate (%g%%)', $this->discountPercent);
    }

    public function getPolicyCode(): string
    {
        return self::CODE;
    }
}
