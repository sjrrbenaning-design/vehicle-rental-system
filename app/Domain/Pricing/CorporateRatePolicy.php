<?php

namespace App\Domain\Pricing;

use App\Domain\Exceptions\DomainRuleException;

/**
 * Corporate account rate policy applying negotiated corporate discounts.
 */
class CorporateRatePolicy extends RentalRatePolicy
{
    public const CODE = 'corporate';

    public const DEFAULT_DISCOUNT_PERCENT = 15.0;

    private float $corporateDiscountPercent;

    public function __construct(
        float $dailyRate,
        int $rentalDays,
        float $corporateDiscountPercent = self::DEFAULT_DISCOUNT_PERCENT,
    ) {
        parent::__construct($dailyRate, $rentalDays);

        if ($corporateDiscountPercent <= 0 || $corporateDiscountPercent > 100) {
            throw new DomainRuleException('Corporate discount percentage must be between 0 and 100.');
        }

        $this->corporateDiscountPercent = $corporateDiscountPercent;
    }

    public function getCorporateDiscountPercent(): float
    {
        return $this->corporateDiscountPercent;
    }

    public function calculateDiscount(): float
    {
        return round($this->calculateSubtotal() * ($this->corporateDiscountPercent / 100), 2);
    }

    public function getPolicyName(): string
    {
        return sprintf('Corporate Rate (%g%%)', $this->corporateDiscountPercent);
    }

    public function getPolicyCode(): string
    {
        return self::CODE;
    }
}
