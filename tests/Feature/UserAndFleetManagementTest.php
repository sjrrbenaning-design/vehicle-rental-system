<?php

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Database\Seeders\FleetAndUserSeeder;

it('enforces admin vs staff authorization across user and fleet modules', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['category_id' => $category->id]);

    // Admin has full access to User Management, Categories, Vehicles, and Fleet Report
    $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('user.index'))->assertOk();
    $this->actingAs($admin)->get(route('vehicle-categories.create'))->assertOk();
    $this->actingAs($admin)->get(route('vehicles.create'))->assertOk();
    $this->actingAs($admin)->get(route('reports.fleet-utilization'))->assertOk();

    // Staff can view fleet, categories, and report, but gets 403 on User Management & Fleet mutations
    $this->actingAs($staff)->get(route('dashboard'))->assertOk();
    $this->actingAs($staff)->get(route('vehicle-categories.index'))->assertOk();
    $this->actingAs($staff)->get(route('vehicles.index'))->assertOk();
    $this->actingAs($staff)->get(route('vehicles.show', $vehicle))->assertOk();
    $this->actingAs($staff)->get(route('reports.fleet-utilization'))->assertOk();

    $this->actingAs($staff)->get(route('user.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('users.create'))->assertForbidden();
    $this->actingAs($staff)->get(route('vehicle-categories.create'))->assertForbidden();
    $this->actingAs($staff)->get(route('vehicles.create'))->assertForbidden();
    $this->actingAs($staff)->post(route('vehicles.store'), [
        'category_id' => $category->id,
        'plate_number' => 'STF-9999',
        'brand' => 'Toyota',
        'model' => 'Wigo',
        'year' => 2024,
        'daily_rate' => 1500,
        'odometer_km' => 1000,
        'status' => Vehicle::STATUS_AVAILABLE,
    ])->assertForbidden();
});

it('blocks deactivated users from signing in', function (): void {
    $inactiveUser = User::factory()->inactive()->create([
        'email' => 'deactivated@vehiclerental.test',
    ]);

    $response = $this->post('/login', [
        'email' => $inactiveUser->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('manages categories and vehicles while enforcing odometer rollback protection', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('vehicle-categories.store'), [
        'name' => 'Compact SUV',
        'description' => 'All-terrain family vehicle',
        'default_daily_rate' => 3500,
        'late_fee_per_hour' => 250,
    ])->assertRedirect(route('vehicle-categories.index'));

    $category = VehicleCategory::query()->where('name', 'Compact SUV')->firstOrFail();

    $this->actingAs($admin)->post(route('vehicles.store'), [
        'category_id' => $category->id,
        'plate_number' => 'abc-7777',
        'brand' => 'Toyota',
        'model' => 'Rush',
        'year' => 2025,
        'daily_rate' => 3600,
        'odometer_km' => 12000,
        'status' => Vehicle::STATUS_AVAILABLE,
    ])->assertRedirect(route('vehicles.index'));

    $vehicle = Vehicle::query()->where('plate_number', 'ABC-7777')->firstOrFail();
    expect($vehicle->odometer_km)->toBe(12000);

    // Attempt to roll back odometer reading -> rejected by Vehicle::updateOdometer()
    $this->actingAs($admin)
        ->from(route('vehicles.edit', $vehicle))
        ->put(route('vehicles.update', $vehicle), [
            'category_id' => $category->id,
            'plate_number' => 'ABC-7777',
            'brand' => 'Toyota',
            'model' => 'Rush',
            'year' => 2025,
            'daily_rate' => 3600,
            'odometer_km' => 9000,
            'status' => Vehicle::STATUS_AVAILABLE,
        ])
        ->assertRedirect(route('vehicles.edit', $vehicle))
        ->assertSessionHas('error');

    expect($vehicle->fresh()->odometer_km)->toBe(12000);

    // Cannot delete category while vehicles belong to it
    $this->actingAs($admin)
        ->delete(route('vehicle-categories.destroy', $category))
        ->assertRedirect(route('vehicle-categories.index'))
        ->assertSessionHas('error');

    expect(VehicleCategory::query()->whereKey($category->id)->exists())->toBeTrue();
});

it('seeds fleet and user data and renders the printable fleet utilization report', function (): void {
    $this->seed(FleetAndUserSeeder::class);

    $admin = User::query()->where('email', 'admin@vehiclerental.test')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('reports.fleet-utilization', [
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Fleet Utilization & Status Report')
        ->assertSee('ABC-1024');
});
