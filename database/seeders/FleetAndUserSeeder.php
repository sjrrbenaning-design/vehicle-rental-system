<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FleetAndUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@vehiclerental.test'],
            [
                'name' => 'Josh Reedjie Benaning',
                'student_no' => 'GRP02-ADMIN',
                'role' => User::ROLE_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'staff@vehiclerental.test'],
            [
                'name' => 'Lenard Sasi',
                'student_no' => 'GRP02-STAFF1',
                'role' => User::ROLE_STAFF,
                'status' => User::STATUS_ACTIVE,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'agent@vehiclerental.test'],
            [
                'name' => 'Mark Andrey Sta. Romana',
                'student_no' => 'GRP02-STAFF2',
                'role' => User::ROLE_STAFF,
                'status' => User::STATUS_ACTIVE,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $categories = [
            'Economy Sedan' => VehicleCategory::query()->updateOrCreate(
                ['name' => 'Economy Sedan'],
                [
                    'description' => 'Fuel-efficient 5-seater sedans ideal for city travel.',
                    'default_daily_rate' => 2200.00,
                    'late_fee_per_hour' => 150.00,
                ],
            ),
            'SUV' => VehicleCategory::query()->updateOrCreate(
                ['name' => 'SUV'],
                [
                    'description' => 'Spacious 7-seater sport utility vehicles for family and highway trips.',
                    'default_daily_rate' => 3800.00,
                    'late_fee_per_hour' => 250.00,
                ],
            ),
            'Passenger Van' => VehicleCategory::query()->updateOrCreate(
                ['name' => 'Passenger Van'],
                [
                    'description' => '12-to-15 seater vans for group excursions and corporate shuttles.',
                    'default_daily_rate' => 4800.00,
                    'late_fee_per_hour' => 300.00,
                ],
            ),
            'Pickup Truck' => VehicleCategory::query()->updateOrCreate(
                ['name' => 'Pickup Truck'],
                [
                    'description' => 'Heavy-duty utility pickups for rugged roads and cargo transport.',
                    'default_daily_rate' => 3500.00,
                    'late_fee_per_hour' => 220.00,
                ],
            ),
        ];

        $fleetUnits = [
            [
                'plate_number' => 'ABC-1024',
                'category_id' => $categories['Economy Sedan']->id,
                'brand' => 'Toyota',
                'model' => 'Vios 1.3 XLE',
                'year' => 2024,
                'daily_rate' => 2200.00,
                'odometer_km' => 18450,
                'status' => Vehicle::STATUS_AVAILABLE,
            ],
            [
                'plate_number' => 'NDR-4418',
                'category_id' => $categories['Economy Sedan']->id,
                'brand' => 'Honda',
                'model' => 'City 1.5 S',
                'year' => 2025,
                'daily_rate' => 2400.00,
                'odometer_km' => 9820,
                'status' => Vehicle::STATUS_AVAILABLE,
            ],
            [
                'plate_number' => 'KLM-7782',
                'category_id' => $categories['SUV']->id,
                'brand' => 'Toyota',
                'model' => 'Fortuner 2.4 G',
                'year' => 2024,
                'daily_rate' => 3900.00,
                'odometer_km' => 24100,
                'status' => Vehicle::STATUS_AVAILABLE,
            ],
            [
                'plate_number' => 'XYZ-9015',
                'category_id' => $categories['SUV']->id,
                'brand' => 'Mitsubishi',
                'model' => 'Montero Sport GLS',
                'year' => 2023,
                'daily_rate' => 3750.00,
                'odometer_km' => 31500,
                'status' => Vehicle::STATUS_AVAILABLE,
            ],
            [
                'plate_number' => 'VAN-5501',
                'category_id' => $categories['Passenger Van']->id,
                'brand' => 'Toyota',
                'model' => 'Hiace GL Grandia',
                'year' => 2025,
                'daily_rate' => 4800.00,
                'odometer_km' => 14200,
                'status' => Vehicle::STATUS_AVAILABLE,
            ],
            [
                'plate_number' => 'TRK-3309',
                'category_id' => $categories['Pickup Truck']->id,
                'brand' => 'Ford',
                'model' => 'Ranger Wildtrak',
                'year' => 2023,
                'daily_rate' => 3600.00,
                'odometer_km' => 41200,
                'status' => Vehicle::STATUS_MAINTENANCE,
            ],
        ];

        foreach ($fleetUnits as $unit) {
            Vehicle::query()->updateOrCreate(
                ['plate_number' => $unit['plate_number']],
                $unit,
            );
        }
    }
}
