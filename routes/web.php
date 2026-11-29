<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FleetReportController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RentalContractController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VehicleCategoryController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/myprofile', [ProfileController::class, 'myProfile'])->name('profile.myProfile');

    // Member 1: User Management (Admin-only via UserPolicy)
    Route::get('/users', [UserManagementController::class, 'index'])->name('user.index');
    Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::post('/users/store', [UserManagementController::class, 'store'])->name('user.store');
    Route::get('/users/{id}/edit', [UserManagementController::class, 'edit'])->name('user.edit');
    Route::put('/users/{id}', [UserManagementController::class, 'update'])->name('user.update');
    Route::delete('/users/{id}', [UserManagementController::class, 'destroy'])->name('user.destroy');

    // Member 1: Fleet & Vehicle Master Data
    Route::resource('vehicle-categories', VehicleCategoryController::class);
    Route::resource('vehicles', VehicleController::class);

    // Member 2 & 3: Customer Management, Rental Contracts, Returns & Payments
    Route::resource('customers', CustomerController::class);
    Route::resource('rentals', RentalContractController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/rentals/{rental}/checkout', [RentalContractController::class, 'checkout'])->name('rentals.checkout');
    Route::post('/rentals/{rental}/return', [RentalContractController::class, 'processReturn'])->name('rentals.return');
    Route::post('/rentals/{rental}/cancel', [RentalContractController::class, 'cancel'])->name('rentals.cancel');
    Route::post('/rentals/{rental}/payments', [PaymentController::class, 'store'])->name('rentals.payments.store');
    Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('payments.refund');

    // Operational Reports (Printable)
    Route::get('/reports/fleet-utilization', [FleetReportController::class, 'index'])->name('reports.fleet-utilization');
    Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');

    // Member 3: Audit Trail (Admin-only via AuditLogPolicy)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});

require __DIR__.'/auth.php';
