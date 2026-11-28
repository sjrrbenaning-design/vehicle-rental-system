<?php

use App\Domain\Exceptions\DomainRuleException;
use App\Domain\Pricing\CorporateRatePolicy;
use App\Domain\Pricing\RatePolicyFactory;
use App\Domain\Pricing\RentalRatePolicy;
use App\Domain\Pricing\StandardDailyRatePolicy;
use App\Domain\Pricing\WeeklyDiscountRatePolicy;
use App\Models\Customer;
use App\Models\RentalContract;
use App\Models\Vehicle;
use Tests\TestCase;

uses(TestCase::class);

it('calculates totals with zero discount under StandardDailyRatePolicy', function (): void {
    $policy = new StandardDailyRatePolicy(2500.00, 4);

    expect($policy)->toBeInstanceOf(RentalRatePolicy::class)
        ->and($policy->calculateSubtotal())->toBe(10000.00)
        ->and($policy->calculateDiscount())->toBe(0.00)
        ->and($policy->calculateTotal())->toBe(10000.00)
        ->and($policy->getPolicyName())->toBe('Standard Daily Rate');
});

it('applies weekly discount only for 7 or more rental days under WeeklyDiscountRatePolicy', function (): void {
    $shortPolicy = new WeeklyDiscountRatePolicy(2000.00, 6);
    expect($shortPolicy->calculateSubtotal())->toBe(12000.00)
        ->and($shortPolicy->calculateDiscount())->toBe(0.00)
        ->and($shortPolicy->calculateTotal())->toBe(12000.00);

    $weeklyPolicy = new WeeklyDiscountRatePolicy(2000.00, 7);
    expect($weeklyPolicy)->toBeInstanceOf(RentalRatePolicy::class)
        ->and($weeklyPolicy->calculateSubtotal())->toBe(14000.00)
        ->and($weeklyPolicy->calculateDiscount())->toBe(1400.00)
        ->and($weeklyPolicy->calculateTotal())->toBe(12600.00)
        ->and($weeklyPolicy->getPolicyName())->toBe('Weekly Discount Rate (10%)');
});

it('applies corporate discount under CorporateRatePolicy', function (): void {
    $policy = new CorporateRatePolicy(4000.00, 5);

    expect($policy)->toBeInstanceOf(RentalRatePolicy::class)
        ->and($policy->calculateSubtotal())->toBe(20000.00)
        ->and($policy->calculateDiscount())->toBe(3000.00)
        ->and($policy->calculateTotal())->toBe(17000.00)
        ->and($policy->getPolicyName())->toBe('Corporate Rate (15%)');
});

it('rejects invalid rate or duration invariants in base RentalRatePolicy', function (): void {
    expect(fn () => new StandardDailyRatePolicy(0, 3))
        ->toThrow(DomainRuleException::class, 'greater than zero');

    expect(fn () => new StandardDailyRatePolicy(2000, 0))
        ->toThrow(DomainRuleException::class, 'at least 1 day');

    expect(fn () => new WeeklyDiscountRatePolicy(2000, 7, 0))
        ->toThrow(DomainRuleException::class, 'between 0 and 100');

    expect(fn () => new CorporateRatePolicy(2000, 3, 120))
        ->toThrow(DomainRuleException::class, 'between 0 and 100');
});

it('resolves the right rate policy automatically and validates explicit policy overrides', function (): void {
    $factory = new RatePolicyFactory;
    $vehicle = new Vehicle(['plate_number' => 'ABC-1024', 'daily_rate' => 2500.00]);

    $regularCustomer = new Customer(['full_name' => 'Regular Renter', 'customer_type' => Customer::TYPE_REGULAR]);
    $corporateCustomer = new Customer(['full_name' => 'Corp Renter', 'customer_type' => Customer::TYPE_CORPORATE]);

    expect($factory->resolve($regularCustomer, $vehicle, 3))->toBeInstanceOf(StandardDailyRatePolicy::class)
        ->and($factory->resolve($regularCustomer, $vehicle, 7))->toBeInstanceOf(WeeklyDiscountRatePolicy::class)
        ->and($factory->resolve($corporateCustomer, $vehicle, 2))->toBeInstanceOf(CorporateRatePolicy::class);

    expect(fn () => $factory->resolve($regularCustomer, $vehicle, 3, CorporateRatePolicy::CODE))
        ->toThrow(DomainRuleException::class, 'only available for corporate customers');

    expect(fn () => $factory->resolve($regularCustomer, $vehicle, 3, WeeklyDiscountRatePolicy::CODE))
        ->toThrow(DomainRuleException::class, 'at least 7 rental days');
});

it('enforces valid rental contract state transitions in domain methods', function (): void {
    $contract = new RentalContract([
        'contract_code' => 'RNT-20261128-TEST',
        'subtotal_amount' => 5000,
        'discount_amount' => 0,
        'penalty_amount' => 0,
        'total_amount' => 5000,
        'status' => RentalContract::STATUS_PENDING,
    ]);

    $contract->activate(18500);
    expect($contract->status)->toBe(RentalContract::STATUS_ACTIVE)
        ->and($contract->pickup_odometer_km)->toBe(18500);

    expect(fn () => $contract->cancel('Late mind change'))
        ->toThrow(DomainRuleException::class, 'Only pending contracts may be cancelled');

    $contract->recordReturn(now(), 300.00);
    expect($contract->status)->toBe(RentalContract::STATUS_RETURNED)
        ->and((float) $contract->penalty_amount)->toBe(300.0)
        ->and((float) $contract->total_amount)->toBe(5300.0);
});
