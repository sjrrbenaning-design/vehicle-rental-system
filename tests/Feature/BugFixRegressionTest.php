<?php

use App\Domain\Reports\FleetUtilizationReportGenerator;
use App\Domain\Reports\RevenueReportGenerator;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\ReturnInspection;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\PaymentService;
use App\Services\RentalService;
use Database\Seeders\DatabaseSeeder;

it('logs out and redirects deactivated users attempting to access dashboard or profile', function (): void {
    $inactiveUser = User::factory()->inactive()->create();

    $this->actingAs($inactiveUser)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();

    $this->actingAs($inactiveUser)
        ->get(route('profile.edit'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('renders safe data-confirm attributes without inline javascript interpolation', function (): void {
    $admin = User::factory()->admin()->create();
    $trickyUser = User::factory()->staff()->create([
        'name' => "O'Connor');alert(1);//",
    ]);

    $response = $this->actingAs($admin)->get(route('user.index'));

    $response->assertOk()
        ->assertDontSee('onsubmit="return confirm(', false)
        ->assertSee('data-confirm="Delete user O&#039;Connor&#039;);alert(1);//?"', false);

    expect($trickyUser->exists)->toBeTrue();
});

it('computes gross collected, refunds, and net revenue without double-subtracting refunds', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $customer = Customer::factory()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2500.00]);

    /** @var RentalService $rentalService */
    $rentalService = app(RentalService::class);
    /** @var PaymentService $paymentService */
    $paymentService = app(PaymentService::class);

    $contract = $rentalService->createContract($customer, $vehicle, [
        'start_date' => now()->subDays(2)->toDateTimeString(),
        'expected_return_date' => now()->toDateTimeString(),
    ], $staff);
    $rentalService->checkoutVehicle($contract, $staff);
    $rentalService->processReturn($contract, [
        'actual_return_date' => now()->toDateTimeString(),
        'return_odometer_km' => $vehicle->odometer_km + 50,
        'fuel_level' => ReturnInspection::FUEL_FULL,
        'condition_status' => ReturnInspection::CONDITION_GOOD,
        'damage_fee' => 0,
    ], $staff);

    $paymentA = $paymentService->recordPayment($contract, Payment::METHOD_CASH, 2000.00, ['cash_tendered' => 2000.00], $staff);
    $paymentB = $paymentService->recordPayment($contract, Payment::METHOD_CASH, 3000.00, ['cash_tendered' => 3000.00], $staff);
    $paymentService->refundPayment($paymentB, 'Overcharge correction', $admin);

    /** @var RevenueReportGenerator $generator */
    $generator = app(RevenueReportGenerator::class);
    $report = $generator->generate(now()->subDay(), now()->addDay());

    expect($report['summary']['total_collected'])->toBe(5000.00)
        ->and($report['summary']['total_refunded'])->toBe(3000.00)
        ->and($report['summary']['net_revenue'])->toBe(2000.00)
        ->and($report['summary']['transaction_count'])->toBe(2)
        ->and($report['summary']['refund_count'])->toBe(1);

    // Refund remaining payment too -> net revenue must be 0.00, never negative
    $paymentService->refundPayment($paymentA, 'Full refund', $admin);
    $fullyRefundedReport = $generator->generate(now()->subDay(), now()->addDay());

    expect($fullyRefundedReport['summary']['total_collected'])->toBe(5000.00)
        ->and($fullyRefundedReport['summary']['total_refunded'])->toBe(5000.00)
        ->and($fullyRefundedReport['summary']['net_revenue'])->toBe(0.00);
});

it('blocks deleting vehicles with rental history and users with operational records instead of crashing', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $customer = Customer::factory()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2000.00]);

    /** @var RentalService $rentalService */
    $rentalService = app(RentalService::class);
    $contract = $rentalService->createContract($customer, $vehicle, [
        'start_date' => now()->addDay()->toDateTimeString(),
        'expected_return_date' => now()->addDays(2)->toDateTimeString(),
    ], $staff);
    $rentalService->cancelContract($contract, 'Cancelled booking', $staff);

    $this->actingAs($admin)
        ->delete(route('vehicles.destroy', $vehicle))
        ->assertRedirect(route('vehicles.index'))
        ->assertSessionHas('error');

    expect(Vehicle::query()->whereKey($vehicle->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('user.destroy', $staff->id))
        ->assertRedirect(route('user.index'))
        ->assertSessionHas('error');

    expect(User::query()->whereKey($staff->id)->exists())->toBeTrue();

    // Staff self-deletion via profile must also be blocked cleanly without logging out
    $this->actingAs($staff)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    $this->assertAuthenticatedAs($staff);
    expect(User::query()->whereKey($staff->id)->exists())->toBeTrue();
});

it('prevents manually toggling vehicle status to or from rented in vehicle edit', function (): void {
    $admin = User::factory()->admin()->create();
    $category = VehicleCategory::factory()->create();
    $availableVehicle = Vehicle::factory()->create([
        'category_id' => $category->id,
        'status' => Vehicle::STATUS_AVAILABLE,
    ]);
    $rentedVehicle = Vehicle::factory()->rented()->create([
        'category_id' => $category->id,
    ]);

    // Cannot manually mark an available vehicle as rented
    $this->actingAs($admin)
        ->from(route('vehicles.edit', $availableVehicle))
        ->put(route('vehicles.update', $availableVehicle), [
            'category_id' => $category->id,
            'plate_number' => $availableVehicle->plate_number,
            'brand' => $availableVehicle->brand,
            'model' => $availableVehicle->model,
            'year' => $availableVehicle->year,
            'daily_rate' => $availableVehicle->daily_rate,
            'odometer_km' => $availableVehicle->odometer_km,
            'status' => Vehicle::STATUS_RENTED,
        ])
        ->assertRedirect(route('vehicles.edit', $availableVehicle))
        ->assertSessionHas('error');

    expect($availableVehicle->fresh()->status)->toBe(Vehicle::STATUS_AVAILABLE);

    // Cannot manually flip a rented vehicle back to available
    $this->actingAs($admin)
        ->from(route('vehicles.edit', $rentedVehicle))
        ->put(route('vehicles.update', $rentedVehicle), [
            'category_id' => $category->id,
            'plate_number' => $rentedVehicle->plate_number,
            'brand' => $rentedVehicle->brand,
            'model' => $rentedVehicle->model,
            'year' => $rentedVehicle->year,
            'daily_rate' => $rentedVehicle->daily_rate,
            'odometer_km' => $rentedVehicle->odometer_km,
            'status' => Vehicle::STATUS_AVAILABLE,
        ])
        ->assertRedirect(route('vehicles.edit', $rentedVehicle))
        ->assertSessionHas('error');

    expect($rentedVehicle->fresh()->status)->toBe(Vehicle::STATUS_RENTED);
});

it('blocks cancelling a pending contract that has unrefunded payments', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $customer = Customer::factory()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2000.00]);

    /** @var RentalService $rentalService */
    $rentalService = app(RentalService::class);
    /** @var PaymentService $paymentService */
    $paymentService = app(PaymentService::class);

    $contract = $rentalService->createContract($customer, $vehicle, [
        'start_date' => now()->addDay()->toDateTimeString(),
        'expected_return_date' => now()->addDays(3)->toDateTimeString(),
    ], $staff);

    $payment = $paymentService->recordPayment($contract, Payment::METHOD_CASH, 1000.00, ['cash_tendered' => 1000.00], $staff);

    $this->actingAs($staff)
        ->post(route('rentals.cancel', $contract), ['cancellation_reason' => 'Changed mind'])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('error');

    expect($contract->fresh()->status)->toBe(RentalContract::STATUS_PENDING);

    // Once refunded, cancellation succeeds
    $paymentService->refundPayment($payment, 'Prepayment refunded prior to cancellation', $admin);

    $this->actingAs($staff)
        ->post(route('rentals.cancel', $contract), ['cancellation_reason' => 'Changed mind'])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('success');

    expect($contract->fresh()->status)->toBe(RentalContract::STATUS_CANCELLED);
});

it('returns validation errors instead of 500 on case-insensitive duplicate plate or license numbers', function (): void {
    $admin = User::factory()->admin()->create();
    $category = VehicleCategory::factory()->create();
    Vehicle::factory()->create([
        'category_id' => $category->id,
        'plate_number' => 'ABC-1024',
    ]);
    Customer::factory()->create([
        'license_number' => 'N01-21-004512',
    ]);

    $this->actingAs($admin)
        ->from(route('vehicles.create'))
        ->post(route('vehicles.store'), [
            'category_id' => $category->id,
            'plate_number' => 'abc-1024',
            'brand' => 'Toyota',
            'model' => 'Vios',
            'year' => 2024,
            'daily_rate' => 2200,
            'odometer_km' => 1000,
            'status' => Vehicle::STATUS_AVAILABLE,
        ])
        ->assertRedirect(route('vehicles.create'))
        ->assertSessionHasErrors('plate_number');

    $this->actingAs($admin)
        ->from(route('customers.create'))
        ->post(route('customers.store'), [
            'full_name' => 'Duplicate License Renter',
            'email' => 'dup.license@example.com',
            'phone' => '09171234567',
            'license_number' => 'n01-21-004512',
            'license_expiry' => now()->addYear()->toDateString(),
            'customer_type' => Customer::TYPE_REGULAR,
        ])
        ->assertRedirect(route('customers.create'))
        ->assertSessionHasErrors('license_number');
});

it('computes fleet utilization accurately across overlapping periods and ignores pending bookings', function (): void {
    $staff = User::factory()->staff()->create();
    $customer = Customer::factory()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'category_id' => $category->id,
        'daily_rate' => 2000.00,
        'status' => Vehicle::STATUS_AVAILABLE,
    ]);

    // Pending booking inside window must NOT count toward utilization
    RentalContract::factory()->create([
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'processed_by_user_id' => $staff->id,
        'start_date' => now()->subDays(2)->startOfDay(),
        'expected_return_date' => now()->addDay()->startOfDay(),
        'status' => RentalContract::STATUS_PENDING,
        'total_amount' => 6000.00,
    ]);

    // Completed contract that started BEFORE the report window and ended 3 days into the window
    RentalContract::factory()->completed()->create([
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'processed_by_user_id' => $staff->id,
        'start_date' => now()->subDays(10)->startOfDay(),
        'expected_return_date' => now()->subDays(4)->startOfDay(),
        'actual_return_date' => now()->subDays(3)->startOfDay(),
        'total_amount' => 14000.00,
    ]);

    /** @var FleetUtilizationReportGenerator $generator */
    $generator = app(FleetUtilizationReportGenerator::class);
    $report = $generator->generate(now()->subDays(5), now());

    $row = $report['rows']->firstWhere('vehicle.id', $vehicle->id);

    expect($row)->not->toBeNull()
        ->and($row['rental_count'])->toBe(1)
        ->and($row['rented_days'])->toBe(2)
        ->and($row['gross_billed'])->toBe(14000.00);
});

it('handles malformed date query parameters gracefully on report routes', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('reports.fleet-utilization', ['start_date' => 'not-a-date', 'end_date' => 'invalid']))
        ->assertOk();

    $this->actingAs($staff)
        ->get(route('reports.revenue', ['start_date' => 'bad-date', 'end_date' => 'also-bad']))
        ->assertOk();
});

it('enforces license validity through return date, prevents out-of-order checkout, and rejects return before start', function (): void {
    $staff = User::factory()->staff()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2000.00]);

    // License expires in 2 days, but rental runs for 5 days -> rejected
    $expiringCustomer = Customer::factory()->create([
        'license_expiry' => now()->addDays(2)->toDateString(),
    ]);

    $this->actingAs($staff)
        ->from(route('rentals.create'))
        ->post(route('rentals.store'), [
            'customer_id' => $expiringCustomer->id,
            'vehicle_id' => $vehicle->id,
            'start_date' => now()->addHour()->format('Y-m-d\TH:i'),
            'expected_return_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect(route('rentals.create'))
        ->assertSessionHas('error');

    // Two non-overlapping pending bookings: checking out the later booking now must fail because it overlaps booking 1
    $customerA = Customer::factory()->create();
    $customerB = Customer::factory()->create();

    /** @var RentalService $rentalService */
    $rentalService = app(RentalService::class);
    $earlyBooking = $rentalService->createContract($customerA, $vehicle, [
        'start_date' => now()->addDay()->toDateTimeString(),
        'expected_return_date' => now()->addDays(3)->toDateTimeString(),
    ], $staff);
    $laterBooking = $rentalService->createContract($customerB, $vehicle, [
        'start_date' => now()->addDays(10)->toDateTimeString(),
        'expected_return_date' => now()->addDays(12)->toDateTimeString(),
    ], $staff);

    $this->actingAs($staff)
        ->post(route('rentals.checkout', $laterBooking))
        ->assertRedirect(route('rentals.show', $laterBooking))
        ->assertSessionHas('error');

    expect($laterBooking->fresh()->status)->toBe(RentalContract::STATUS_PENDING);

    // Checkout the earlier booking, then reject return timestamp earlier than start_date
    $rentalService->checkoutVehicle($earlyBooking, $staff);

    $this->actingAs($staff)
        ->post(route('rentals.return', $earlyBooking), [
            'actual_return_date' => $earlyBooking->start_date->copy()->subHour()->format('Y-m-d\TH:i'),
            'return_odometer_km' => $vehicle->odometer_km + 20,
            'fuel_level' => ReturnInspection::FUEL_FULL,
            'condition_status' => ReturnInspection::CONDITION_GOOD,
            'damage_fee' => 0,
        ])
        ->assertRedirect(route('rentals.show', $earlyBooking))
        ->assertSessionHas('error');

    expect($earlyBooking->fresh()->status)->toBe(RentalContract::STATUS_ACTIVE);
});

it('prevents an admin from demoting themselves and renders real profile data and page title', function (): void {
    $admin = User::factory()->admin()->create([
        'name' => 'Real Admin User',
        'email' => 'real.admin@vehiclerental.test',
    ]);

    $this->actingAs($admin)
        ->from(route('user.edit', $admin->id))
        ->put(route('user.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => User::ROLE_STAFF,
            'status' => User::STATUS_ACTIVE,
        ])
        ->assertRedirect(route('user.edit', $admin->id))
        ->assertSessionHas('error');

    expect($admin->fresh()->role)->toBe(User::ROLE_ADMIN);

    $this->actingAs($admin)
        ->get(route('profile.myProfile'))
        ->assertOk()
        ->assertSee('VRMS | My Profile')
        ->assertSee('Real Admin User')
        ->assertSee('real.admin@vehiclerental.test')
        ->assertDontSee('Sonya Taylor');
});

it('keeps vehicle statuses and odometers intact when DatabaseSeeder is run more than once', function (): void {
    $this->seed(DatabaseSeeder::class);

    $rentedSuv = Vehicle::query()->where('plate_number', 'KLM-7782')->firstOrFail();
    $returnedCity = Vehicle::query()->where('plate_number', 'NDR-4418')->firstOrFail();

    expect($rentedSuv->status)->toBe(Vehicle::STATUS_RENTED);
    $cityOdometerAfterFirstSeed = $returnedCity->odometer_km;

    $this->seed(DatabaseSeeder::class);

    expect($rentedSuv->fresh()->status)->toBe(Vehicle::STATUS_RENTED)
        ->and($returnedCity->fresh()->odometer_km)->toBe($cityOdometerAfterFirstSeed);
});
