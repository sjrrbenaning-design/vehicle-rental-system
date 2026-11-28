<?php

namespace App\Domain\Pricing;

use App\Domain\Exceptions\DomainRuleException;

/**
 * Abstract base rate policy demonstrating Abstraction and Inheritance.
 *
 * Centralizes rate/duration validation and subtotal/total calculation while
 * delegating discount rules and policy naming to concrete subclasses.
 */
abstract class RentalRatePolicy
{
    protected float $dailyRate;

    protected int $rentalDays;

    public function __construct(float $dailyRate, int $rentalDays)
    {
        if ($dailyRate <= 0) {
            throw new DomainRuleException('Daily rental rate must be greater than zero.');
        }

        if ($rentalDays < 1) {
            throw new DomainRuleException('Rental duration must be at least 1 day.');
        }

        $this->dailyRate = round($dailyRate, 2);
        $this->rentalDays = $rentalDays;
    }

    public function getDailyRate(): float
    {
        return $this->dailyRate;
    }

    public function getRentalDays(): int
    {
        return $this->rentalDays;
    }

    public function calculateSubtotal(): float
    {
        return round($this->dailyRate * $this->rentalDays, 2);
    }

    abstract public function calculateDiscount(): float;

    public function calculateTotal(): float
    {
        return max(0.0, round($this->calculateSubtotal() - $this->calculateDiscount(), 2));
    }

    abstract public function getPolicyName(): string;

    abstract public function getPolicyCode(): string;
}
