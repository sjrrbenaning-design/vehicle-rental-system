<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $metrics = [
            'total_vehicles' => Vehicle::query()->count(),
            'available_vehicles' => Vehicle::query()->where('status', Vehicle::STATUS_AVAILABLE)->count(),
            'rented_vehicles' => Vehicle::query()->where('status', Vehicle::STATUS_RENTED)->count(),
            'maintenance_vehicles' => Vehicle::query()->where('status', Vehicle::STATUS_MAINTENANCE)->count(),
            'total_categories' => VehicleCategory::query()->count(),
            'active_users' => User::query()->where('status', User::STATUS_ACTIVE)->count(),
            'total_customers' => Customer::query()->count(),
            'active_rentals' => RentalContract::query()->where('status', RentalContract::STATUS_ACTIVE)->count(),
            'pending_rentals' => RentalContract::query()->where('status', RentalContract::STATUS_PENDING)->count(),
            'total_revenue' => (float) Payment::query()->where('status', Payment::STATUS_PAID)->sum('amount'),
            'daily_fleet_potential' => (float) Vehicle::query()
                ->where('status', Vehicle::STATUS_AVAILABLE)
                ->sum('daily_rate'),
        ];

        $recentVehicles = Vehicle::query()
            ->with('category')
            ->latest()
            ->limit(6)
            ->get();

        $recentContracts = RentalContract::query()
            ->with(['customer', 'vehicle'])
            ->latest()
            ->limit(5)
            ->get();

        $categories = VehicleCategory::query()
            ->withCount('vehicles')
            ->orderBy('name')
            ->get();

        return view('dashboard', compact('metrics', 'recentVehicles', 'recentContracts', 'categories'));
    }
}
