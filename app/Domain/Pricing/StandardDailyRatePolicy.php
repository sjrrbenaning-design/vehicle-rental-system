<?php

namespace App\Domain\Pricing;

/**
 * Standard daily rate policy with zero promotional discount.
 */
class StandardDailyRatePolicy extends RentalRatePolicy
{
    public const CODE = 'standard_daily';

    public function calculateDiscount(): float
    {
        return 0.0;
    }

    public function getPolicyName(): string
    {
        return 'Standard Daily Rate';
    }

    public function getPolicyCode(): string
    {
        return self::CODE;
    }
}
