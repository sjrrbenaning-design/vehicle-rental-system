<?php

use App\Domain\Exceptions\DomainRuleException;
use App\Models\User;
use App\Models\Vehicle;

it('protects vehicle odometer monotonic invariant via encapsulation', function (): void {
    $vehicle = new Vehicle([
        'plate_number' => 'ABC-1024',
        'odometer_km' => 15000,
        'daily_rate' => 2500.00,
        'status' => Vehicle::STATUS_AVAILABLE,
    ]);

    $vehicle->updateOdometer(15600);
    expect($vehicle->odometer_km)->toBe(15600);

    expect(fn () => $vehicle->updateOdometer(15599))
        ->toThrow(DomainRuleException::class, 'cannot be lower than current reading');

    expect(fn () => $vehicle->updateOdometer(-10))
        ->toThrow(DomainRuleException::class, 'cannot be negative');
});

it('enforces valid vehicle status transitions and rejects illegal state changes', function (): void {
    $vehicle = new Vehicle([
        'plate_number' => 'KLM-7782',
        'odometer_km' => 10000,
        'daily_rate' => 3800.00,
        'status' => Vehicle::STATUS_AVAILABLE,
    ]);

    $vehicle->markAsRented();
    expect($vehicle->status)->toBe(Vehicle::STATUS_RENTED)
        ->and($vehicle->isAvailable())->toBeFalse();

    expect(fn () => $vehicle->markAsRented())
        ->toThrow(DomainRuleException::class, 'cannot be rented');

    expect(fn () => $vehicle->markUnderMaintenance())
        ->toThrow(DomainRuleException::class, 'while currently rented');

    expect(fn () => $vehicle->retire())
        ->toThrow(DomainRuleException::class, 'while currently rented');

    $vehicle->markAsAvailable();
    expect($vehicle->isAvailable())->toBeTrue();

    $vehicle->markUnderMaintenance();
    expect($vehicle->status)->toBe(Vehicle::STATUS_MAINTENANCE);

    $vehicle->retire();
    expect($vehicle->status)->toBe(Vehicle::STATUS_RETIRED);

    expect(fn () => $vehicle->markAsAvailable())
        ->toThrow(DomainRuleException::class, 'Retired vehicle');
});

it('validates positive daily rate and user activation state controls', function (): void {
    $invalidVehicle = new Vehicle([
        'plate_number' => 'ZERO-001',
        'daily_rate' => 0,
    ]);

    expect(fn () => $invalidVehicle->getDailyRate())
        ->toThrow(DomainRuleException::class, 'greater than zero');

    $user = new User(['role' => User::ROLE_STAFF, 'status' => User::STATUS_ACTIVE]);
    expect($user->isStaff())->toBeTrue()
        ->and($user->isActive())->toBeTrue();

    $user->deactivate();
    expect($user->isActive())->toBeFalse();

    $user->activate();
    expect($user->isActive())->toBeTrue();
});
