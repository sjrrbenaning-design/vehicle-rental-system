<?php

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\ReturnInspection;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\RentalService;
use Database\Seeders\DatabaseSeeder;

it('processes vehicle returns, calculates late and damage penalties, updates odometer, and logs audit events', function (): void {
    $staff = User::factory()->staff()->create();
    $customer = Customer::factory()->create();
    $category = VehicleCategory::factory()->create([
        'default_daily_rate' => 2000.00,
        'late_fee_per_hour' => 200.00,
    ]);
    $vehicle = Vehicle::factory()->create([
        'category_id' => $category->id,
        'daily_rate' => 2000.00,
        'odometer_km' => 10000,
        'status' => Vehicle::STATUS_AVAILABLE,
    ]);

    /** @var RentalService $rentalService */
    $rentalService = app(RentalService::class);

    $start = now()->subDays(2)->startOfHour();
    $expectedReturn = $start->copy()->addDays(2);

    $contract = $rentalService->createContract($customer, $vehicle, [
        'start_date' => $start->toDateTimeString(),
        'expected_return_date' => $expectedReturn->toDateTimeString(),
    ], $staff);
    $rentalService->checkoutVehicle($contract, $staff, 10050);

    // Reject return odometer lower than pickup odometer (10050)
    $this->actingAs($staff)
        ->post(route('rentals.return', $contract), [
            'actual_return_date' => $expectedReturn->copy()->addHours(3)->format('Y-m-d\TH:i'),
            'return_odometer_km' => 9999,
            'fuel_level' => ReturnInspection::FUEL_FULL,
            'condition_status' => ReturnInspection::CONDITION_GOOD,
            'damage_fee' => 0,
        ])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('error');

    expect($contract->fresh()->status)->toBe(RentalContract::STATUS_ACTIVE);

    // Return 3 hours late with 500 damage fee -> late_fee = 3 * 200 = 600, total penalty = 1100
    $this->actingAs($staff)
        ->post(route('rentals.return', $contract), [
            'actual_return_date' => $expectedReturn->copy()->addHours(3)->format('Y-m-d\TH:i'),
            'return_odometer_km' => 10320,
            'fuel_level' => ReturnInspection::FUEL_HALF,
            'condition_status' => ReturnInspection::CONDITION_MINOR_DAMAGE,
            'damage_fee' => 500.00,
            'damage_notes' => 'Scratch on rear bumper',
        ])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('success');

    $contract->refresh();
    $vehicle->refresh();
    $inspection = $contract->returnInspection;

    expect($contract->status)->toBe(RentalContract::STATUS_RETURNED)
        ->and((float) $contract->penalty_amount)->toBe(1100.00)
        ->and((float) $contract->total_amount)->toBe(5100.00)
        ->and($vehicle->status)->toBe(Vehicle::STATUS_AVAILABLE)
        ->and($vehicle->odometer_km)->toBe(10320)
        ->and($inspection)->not->toBeNull()
        ->and($inspection->late_hours)->toBe(3)
        ->and((float) $inspection->late_fee)->toBe(600.00)
        ->and((float) $inspection->damage_fee)->toBe(500.00);

    expect(AuditLog::query()->where('action', 'return_inspection.recorded')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'contract.returned')->exists())->toBeTrue();
});

it('places vehicle under maintenance when return inspection reports major damage', function (): void {
    $staff = User::factory()->staff()->create();
    $customer = Customer::factory()->create();
    $category = VehicleCategory::factory()->create(['late_fee_per_hour' => 150.00]);
    $vehicle = Vehicle::factory()->create([
        'category_id' => $category->id,
        'daily_rate' => 3000.00,
        'odometer_km' => 20000,
    ]);

    /** @var RentalService $rentalService */
    $rentalService = app(RentalService::class);
    $contract = $rentalService->createContract($customer, $vehicle, [
        'start_date' => now()->subDay()->toDateTimeString(),
        'expected_return_date' => now()->addDay()->toDateTimeString(),
    ], $staff);
    $rentalService->checkoutVehicle($contract, $staff);

    $this->actingAs($staff)
        ->post(route('rentals.return', $contract), [
            'actual_return_date' => now()->format('Y-m-d\TH:i'),
            'return_odometer_km' => 20180,
            'fuel_level' => ReturnInspection::FUEL_QUARTER,
            'condition_status' => ReturnInspection::CONDITION_MAJOR_DAMAGE,
            'damage_fee' => 8500.00,
            'damage_notes' => 'Front windshield cracked',
        ])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('success');

    expect($vehicle->fresh()->status)->toBe(Vehicle::STATUS_MAINTENANCE)
        ->and($contract->fresh()->status)->toBe(RentalContract::STATUS_RETURNED)
        ->and((float) $contract->fresh()->penalty_amount)->toBe(8500.00);
});

it('records multi-method payments, blocks overpayments, auto-completes settled returned contracts, and restricts refunds to admin', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $customer = Customer::factory()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id, 'daily_rate' => 2500.00]);

    /** @var RentalService $rentalService */
    $rentalService = app(RentalService::class);
    $contract = $rentalService->createContract($customer, $vehicle, [
        'start_date' => now()->subDays(2)->toDateTimeString(),
        'expected_return_date' => now()->toDateTimeString(),
    ], $staff);
    $rentalService->checkoutVehicle($contract, $staff);
    $rentalService->processReturn($contract, [
        'actual_return_date' => now()->toDateTimeString(),
        'return_odometer_km' => $vehicle->odometer_km + 100,
        'fuel_level' => ReturnInspection::FUEL_FULL,
        'condition_status' => ReturnInspection::CONDITION_GOOD,
        'damage_fee' => 0,
    ], $staff);

    $contract->refresh();
    expect((float) $contract->total_amount)->toBe(5000.00);

    // Reject overpayment
    $this->actingAs($staff)
        ->post(route('rentals.payments.store', $contract), [
            'payment_method' => Payment::METHOD_CASH,
            'amount' => 6000.00,
            'cash_tendered' => 6000.00,
        ])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('error');

    expect(Payment::query()->count())->toBe(0);

    // Partial payment via Cash (2000) -> remains returned
    $this->actingAs($staff)
        ->post(route('rentals.payments.store', $contract), [
            'payment_method' => Payment::METHOD_CASH,
            'amount' => 2000.00,
            'cash_tendered' => 2500.00,
        ])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('success');

    expect($contract->fresh()->status)->toBe(RentalContract::STATUS_RETURNED)
        ->and($contract->fresh()->getRemainingBalance())->toBe(3000.00);

    // Remaining balance via Card (3000) -> auto-completes contract
    $this->actingAs($staff)
        ->post(route('rentals.payments.store', $contract), [
            'payment_method' => Payment::METHOD_CARD,
            'amount' => 3000.00,
            'card_last_four' => '8844',
            'approval_code' => 'AUTH7712',
        ])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('success');

    expect($contract->fresh()->status)->toBe(RentalContract::STATUS_COMPLETED)
        ->and($contract->fresh()->getRemainingBalance())->toBe(0.00);

    $cardPayment = Payment::query()->where('payment_method', Payment::METHOD_CARD)->firstOrFail();

    // Staff cannot refund; Admin can refund
    $this->actingAs($staff)
        ->post(route('payments.refund', $cardPayment), ['refund_reason' => 'Unauthorized attempt'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('payments.refund', $cardPayment), ['refund_reason' => 'Duplicate terminal charge'])
        ->assertRedirect(route('rentals.show', $contract))
        ->assertSessionHas('success');

    expect($cardPayment->fresh()->status)->toBe(Payment::STATUS_REFUNDED)
        ->and($contract->fresh()->status)->toBe(RentalContract::STATUS_RETURNED)
        ->and($contract->fresh()->getRemainingBalance())->toBe(3000.00);
});

it('renders revenue report for admin and staff and restricts audit logs to admin', function (): void {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@vehiclerental.test')->firstOrFail();
    $staff = User::query()->where('email', 'staff@vehiclerental.test')->firstOrFail();

    $this->actingAs($staff)
        ->get(route('reports.revenue', [
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Revenue & Payments Report')
        ->assertSee('BDO-2026-884120');

    $this->actingAs($admin)
        ->get(route('reports.revenue'))
        ->assertOk();

    // Audit log access: Staff -> 403, Admin -> 200
    $this->actingAs($staff)->get(route('audit-logs.index'))->assertForbidden();

    $this->actingAs($admin)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('Operational Audit Trail')
        ->assertSee('payment.recorded');
});
