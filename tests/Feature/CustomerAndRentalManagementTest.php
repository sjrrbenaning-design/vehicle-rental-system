<?php

use App\Domain\Exceptions\DomainRuleException;
use App\Models\Customer;
use App\Models\RentalContract;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\RentalService;
use Database\Seeders\DatabaseSeeder;

it('allows admin and staff to manage customers while restricting delete to admin', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get(route('customers.index'))->assertOk();
    $this->actingAs($staff)->get(route('customers.create'))->assertOk();

    $this->actingAs($staff)->post(route('customers.store'), [
        'full_name' => 'Elena Mendoza',
        'email' => 'elena@example.com',
        'phone' => '09171234567',
        'license_number' => 'n02-21-554433',
        'license_expiry' => now()->addYears(2)->toDateString(),
        'customer_type' => Customer::TYPE_REGULAR,
    ])->assertRedirect(route('customers.index'));

    $customer = Customer::query()->where('email', 'elena@example.com')->firstOrFail();
    expect($customer->license_number)->toBe('N02-21-554433');

    // Staff cannot delete customers; Admin can if no contracts exist
    $this->actingAs($staff)->delete(route('customers.destroy', $customer))->assertForbidden();
    $this->actingAs($admin)->delete(route('customers.destroy', $customer))->assertRedirect(route('customers.index'));

    expect(Customer::query()->whereKey($customer->id)->exists())->toBeFalse();
});

it('rejects ineligible customers who are blacklisted, have expired licenses, or have unpaid returned contracts', function (): void {
    $staff = User::factory()->staff()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2500]);

    $blacklisted = Customer::factory()->blacklisted()->create();
    $expired = Customer::factory()->expiredLicense()->create();
    $unpaidCustomer = Customer::factory()->create();

    RentalContract::factory()->returned()->create([
        'customer_id' => $unpaidCustomer->id,
        'vehicle_id' => Vehicle::factory()->create(['category_id' => $category->id])->id,
        'processed_by_user_id' => $staff->id,
        'total_amount' => 5000.00,
    ]);

    foreach ([$blacklisted, $expired, $unpaidCustomer] as $ineligibleCustomer) {
        $this->actingAs($staff)
            ->from(route('rentals.create'))
            ->post(route('rentals.store'), [
                'customer_id' => $ineligibleCustomer->id,
                'vehicle_id' => $vehicle->id,
                'start_date' => now()->addDay()->format('Y-m-d\TH:i'),
                'expected_return_date' => now()->addDays(3)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHas('error');
    }

    expect(RentalContract::query()->where('vehicle_id', $vehicle->id)->count())->toBe(0);
});

it('prevents overlapping bookings on the same vehicle', function (): void {
    $staff = User::factory()->staff()->create();
    $customerA = Customer::factory()->create();
    $customerB = Customer::factory()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 3000]);

    $this->actingAs($staff)->post(route('rentals.store'), [
        'customer_id' => $customerA->id,
        'vehicle_id' => $vehicle->id,
        'start_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
        'expected_return_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
    ])->assertRedirect();

    // Overlapping date window for customer B -> rejected
    $this->actingAs($staff)
        ->from(route('rentals.create'))
        ->post(route('rentals.store'), [
            'customer_id' => $customerB->id,
            'vehicle_id' => $vehicle->id,
            'start_date' => now()->addDays(4)->format('Y-m-d\TH:i'),
            'expected_return_date' => now()->addDays(7)->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect(route('rentals.create'))
        ->assertSessionHas('error');

    expect(RentalContract::query()->where('vehicle_id', $vehicle->id)->count())->toBe(1);
});

it('transitions contract from pending to active on checkout and marks vehicle as rented', function (): void {
    $staff = User::factory()->staff()->create();
    $corporateCustomer = Customer::factory()->corporate()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'category_id' => $category->id,
        'daily_rate' => 4000,
        'odometer_km' => 15000,
        'status' => Vehicle::STATUS_AVAILABLE,
    ]);

    $this->actingAs($staff)->post(route('rentals.store'), [
        'customer_id' => $corporateCustomer->id,
        'vehicle_id' => $vehicle->id,
        'start_date' => now()->addHour()->format('Y-m-d\TH:i'),
        'expected_return_date' => now()->addDays(4)->addHour()->format('Y-m-d\TH:i'),
    ])->assertRedirect();

    $contract = RentalContract::query()->firstOrFail();

    // Corporate rate: 4 days * 4000 = 16000 subtotal, 15% discount = 2400, total = 13600
    expect($contract->status)->toBe(RentalContract::STATUS_PENDING)
        ->and((float) $contract->subtotal_amount)->toBe(16000.0)
        ->and((float) $contract->discount_amount)->toBe(2400.0)
        ->and((float) $contract->total_amount)->toBe(13600.0)
        ->and($vehicle->fresh()->status)->toBe(Vehicle::STATUS_AVAILABLE);

    $this->actingAs($staff)
        ->post(route('rentals.checkout', $contract), [
            'pickup_odometer_km' => 15025,
        ])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('success');

    expect($contract->fresh()->status)->toBe(RentalContract::STATUS_ACTIVE)
        ->and($contract->fresh()->pickup_odometer_km)->toBe(15025)
        ->and($vehicle->fresh()->status)->toBe(Vehicle::STATUS_RENTED)
        ->and($vehicle->fresh()->odometer_km)->toBe(15025);
});

it('allows cancelling pending contracts and blocks cancelling active contracts', function (): void {
    $staff = User::factory()->staff()->create();
    $customer = Customer::factory()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2200]);

    /** @var RentalService $rentalService */
    $rentalService = app(RentalService::class);

    $pendingContract = $rentalService->createContract($customer, $vehicle, [
        'start_date' => now()->addDay()->toDateTimeString(),
        'expected_return_date' => now()->addDays(8)->toDateTimeString(),
    ], $staff);

    // 7 days -> weekly discount 10%
    expect((float) $pendingContract->discount_amount)->toBe(1540.0);

    $this->actingAs($staff)
        ->post(route('rentals.cancel', $pendingContract), [
            'cancellation_reason' => 'Customer postponed trip',
        ])
        ->assertRedirect(route('rentals.show', $pendingContract))
        ->assertSessionHas('success');

    expect($pendingContract->fresh()->status)->toBe(RentalContract::STATUS_CANCELLED)
        ->and($pendingContract->fresh()->cancellation_reason)->toBe('Customer postponed trip');

    // Create & checkout a second contract -> cancelling must be rejected
    $activeContract = $rentalService->createContract($customer, $vehicle, [
        'start_date' => now()->addDay()->toDateTimeString(),
        'expected_return_date' => now()->addDays(3)->toDateTimeString(),
    ], $staff);
    $rentalService->checkoutVehicle($activeContract, $staff);

    $this->actingAs($staff)
        ->post(route('rentals.cancel', $activeContract), [
            'cancellation_reason' => 'Attempt invalid cancel',
        ])
        ->assertRedirect(route('rentals.show', $activeContract))
        ->assertSessionHas('error');

    expect($activeContract->fresh()->status)->toBe(RentalContract::STATUS_ACTIVE);
    expect(fn () => $rentalService->cancelContract($activeContract->fresh(), 'Illegal', $staff))
        ->toThrow(DomainRuleException::class);
});

it('seeds demo customers and rental contracts cleanly', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(Customer::query()->count())->toBeGreaterThanOrEqual(5)
        ->and(RentalContract::query()->count())->toBeGreaterThanOrEqual(2);

    $admin = User::query()->where('email', 'admin@vehiclerental.test')->firstOrFail();

    $this->actingAs($admin)->get(route('customers.index'))->assertOk();
    $this->actingAs($admin)->get(route('rentals.index'))->assertOk();
    $this->actingAs($admin)->get(route('dashboard'))->assertOk();
});
