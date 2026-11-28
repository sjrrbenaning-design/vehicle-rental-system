<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\RentalContract;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RentalService;
use Illuminate\Database\Seeder;

class CustomerAndRentalSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            Customer::query()->updateOrCreate(
                ['email' => 'maria.santos@example.com'],
                [
                    'full_name' => 'Maria Clara Santos',
                    'phone' => '09171112233',
                    'license_number' => 'N01-21-004512',
                    'license_expiry' => now()->addYears(3)->toDateString(),
                    'customer_type' => Customer::TYPE_REGULAR,
                    'is_blacklisted' => false,
                ],
            ),
            Customer::query()->updateOrCreate(
                ['email' => 'fleet@acme-logistics.ph'],
                [
                    'full_name' => 'ACME Logistics Corp.',
                    'phone' => '09185554400',
                    'license_number' => 'CORP-24-889100',
                    'license_expiry' => now()->addYears(4)->toDateString(),
                    'customer_type' => Customer::TYPE_CORPORATE,
                    'is_blacklisted' => false,
                ],
            ),
            Customer::query()->updateOrCreate(
                ['email' => 'carlos.reyes@example.com'],
                [
                    'full_name' => 'Carlos Miguel Reyes',
                    'phone' => '09193334455',
                    'license_number' => 'N03-19-772310',
                    'license_expiry' => now()->addYears(2)->toDateString(),
                    'customer_type' => Customer::TYPE_REGULAR,
                    'is_blacklisted' => false,
                ],
            ),
            Customer::query()->updateOrCreate(
                ['email' => 'expired.driver@example.com'],
                [
                    'full_name' => 'Juan Dela Cruz (Expired License)',
                    'phone' => '09204445566',
                    'license_number' => 'N04-15-110022',
                    'license_expiry' => now()->subMonths(2)->toDateString(),
                    'customer_type' => Customer::TYPE_REGULAR,
                    'is_blacklisted' => false,
                ],
            ),
            Customer::query()->updateOrCreate(
                ['email' => 'blocked.renter@example.com'],
                [
                    'full_name' => 'Marco Antonio (Blacklisted)',
                    'phone' => '09218889900',
                    'license_number' => 'N05-20-991144',
                    'license_expiry' => now()->addYear()->toDateString(),
                    'customer_type' => Customer::TYPE_REGULAR,
                    'is_blacklisted' => true,
                ],
            ),
        ];

        if (RentalContract::query()->exists()) {
            return;
        }

        $staff = User::query()->where('email', 'staff@vehiclerental.test')->first()
            ?? User::query()->first();
        $sedan = Vehicle::query()->where('plate_number', 'ABC-1024')->first();
        $suv = Vehicle::query()->where('plate_number', 'KLM-7782')->first();

        if ($staff === null || $sedan === null || $suv === null) {
            return;
        }

        /** @var RentalService $rentalService */
        $rentalService = app(RentalService::class);

        // 1. Checked-out Active Contract (Corporate Rate)
        $activeContract = $rentalService->createContract($customers[1], $suv, [
            'start_date' => now()->subDays(1)->format('Y-m-d H:i:s'),
            'expected_return_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
        ], $staff);
        $rentalService->checkoutVehicle($activeContract, $staff);

        // 2. Pending Weekly Reservation (Weekly Discount Rate)
        $rentalService->createContract($customers[0], $sedan, [
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'expected_return_date' => now()->addDays(10)->format('Y-m-d H:i:s'),
        ], $staff);
    }
}
