<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\ReturnInspection;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Services\RentalService;
use Illuminate\Database\Seeder;

class ReturnPaymentAndAuditSeeder extends Seeder
{
    public function run(): void
    {
        if (ReturnInspection::query()->exists() || Payment::query()->exists()) {
            return;
        }

        $staff = User::query()->where('email', 'agent@vehiclerental.test')->first()
            ?? User::query()->where('role', User::ROLE_STAFF)->first()
            ?? User::query()->first();

        $carlos = Customer::query()->where('email', 'carlos.reyes@example.com')->first();
        $maria = Customer::query()->where('email', 'maria.santos@example.com')->first();
        $city = Vehicle::query()->where('plate_number', 'NDR-4418')->first();
        $montero = Vehicle::query()->where('plate_number', 'XYZ-9015')->first();

        if ($staff === null || $carlos === null || $maria === null || $city === null || $montero === null) {
            return;
        }

        /** @var RentalService $rentalService */
        $rentalService = app(RentalService::class);
        /** @var PaymentService $paymentService */
        $paymentService = app(PaymentService::class);

        // 1. Completed Contract with Return Inspection + Full Bank Transfer Payment
        $completedContract = $rentalService->createContract($carlos, $city, [
            'start_date' => now()->subDays(5)->format('Y-m-d H:i:s'),
            'expected_return_date' => now()->subDays(2)->format('Y-m-d H:i:s'),
        ], $staff);

        $rentalService->checkoutVehicle($completedContract, $staff, $city->odometer_km);
        $rentalService->processReturn($completedContract, [
            'actual_return_date' => now()->subDays(2)->format('Y-m-d H:i:s'),
            'return_odometer_km' => (int) $city->odometer_km + 240,
            'fuel_level' => ReturnInspection::FUEL_FULL,
            'condition_status' => ReturnInspection::CONDITION_GOOD,
            'damage_fee' => 0.00,
            'damage_notes' => 'Returned clean with full tank.',
        ], $staff);

        $completedContract->refresh();
        $paymentService->recordPayment(
            $completedContract,
            Payment::METHOD_BANK_TRANSFER,
            (float) $completedContract->total_amount,
            [
                'bank_name' => 'BDO Unibank',
                'transfer_reference' => 'BDO-2026-884120',
            ],
            $staff,
        );

        // 2. Returned Contract with Overdue Late Fee + Minor Damage Fee + Partial Cash Payment
        $returnedContract = $rentalService->createContract($maria, $montero, [
            'start_date' => now()->subDays(4)->format('Y-m-d H:i:s'),
            'expected_return_date' => now()->subHours(5)->format('Y-m-d H:i:s'),
        ], $staff);

        $rentalService->checkoutVehicle($returnedContract, $staff, $montero->odometer_km);
        $rentalService->processReturn($returnedContract, [
            'actual_return_date' => now()->subHours(2)->format('Y-m-d H:i:s'),
            'return_odometer_km' => (int) $montero->odometer_km + 410,
            'fuel_level' => ReturnInspection::FUEL_THREE_QUARTERS,
            'condition_status' => ReturnInspection::CONDITION_MINOR_DAMAGE,
            'damage_fee' => 1500.00,
            'damage_notes' => 'Minor scuff on rear right bumper.',
        ], $staff);

        $returnedContract->refresh();
        $partialAmount = round((float) $returnedContract->total_amount * 0.5, 2);
        $paymentService->recordPayment(
            $returnedContract,
            Payment::METHOD_CASH,
            $partialAmount,
            ['cash_tendered' => ceil($partialAmount / 100) * 100],
            $staff,
        );
    }
}
