<?php

namespace App\Domain\Pricing;

use App\Domain\Exceptions\DomainRuleException;
use App\Models\Customer;
use App\Models\Vehicle;

/**
 * Resolves the appropriate RentalRatePolicy subclass based on customer tier
 * and rental duration.
 */
class RatePolicyFactory
{
    public function resolve(
        Customer $customer,
        Vehicle $vehicle,
        int $rentalDays,
        ?string $preferredPolicy = null,
    ): RentalRatePolicy {
        $dailyRate = $vehicle->getDailyRate();
        $policyCode = trim((string) $preferredPolicy);

        if ($policyCode === '' || $policyCode === 'auto') {
            if ($customer->isCorporate()) {
                return new CorporateRatePolicy($dailyRate, $rentalDays);
            }

            if ($rentalDays >= WeeklyDiscountRatePolicy::MINIMUM_DAYS) {
                return new WeeklyDiscountRatePolicy($dailyRate, $rentalDays);
            }

            return new StandardDailyRatePolicy($dailyRate, $rentalDays);
        }

        return match ($policyCode) {
            CorporateRatePolicy::CODE => $this->resolveCorporate($customer, $dailyRate, $rentalDays),
            WeeklyDiscountRatePolicy::CODE => $this->resolveWeekly($dailyRate, $rentalDays),
            StandardDailyRatePolicy::CODE => new StandardDailyRatePolicy($dailyRate, $rentalDays),
            default => throw new DomainRuleException(sprintf('Unknown rental rate policy "%s".', $policyCode)),
        };
    }

    private function resolveCorporate(Customer $customer, float $dailyRate, int $rentalDays): CorporateRatePolicy
    {
        if (! $customer->isCorporate()) {
            throw new DomainRuleException('Corporate rate policy is only available for corporate customers.');
        }

        return new CorporateRatePolicy($dailyRate, $rentalDays);
    }

    private function resolveWeekly(float $dailyRate, int $rentalDays): WeeklyDiscountRatePolicy
    {
        if ($rentalDays < WeeklyDiscountRatePolicy::MINIMUM_DAYS) {
            throw new DomainRuleException(
                sprintf('Weekly discount policy requires at least %d rental days.', WeeklyDiscountRatePolicy::MINIMUM_DAYS)
            );
        }

        return new WeeklyDiscountRatePolicy($dailyRate, $rentalDays);
    }
}
