@extends('layouts.master')

@section('title', 'VRMS | Dashboard')

@section('contents')
<div class="md:flex block items-center justify-between mb-6 mt-[2rem] page-header-breadcrumb">
    <div class="my-auto">
        <h5 class="page-title text-[1.3125rem] font-semibold text-defaulttextcolor mb-0">Vehicle Rental Fleet Dashboard</h5>
        <p class="text-[0.8125rem] text-textmuted mb-0">Group 02 &mdash; Fleet readiness, vehicle categories, and user role overview</p>
    </div>
    <div class="flex flex-wrap gap-2 mt-3 md:mt-0">
        @can('create', \App\Models\RentalContract::class)
            <a href="{{ route('rentals.create') }}" class="ti-btn ti-btn-primary-full !text-white">
                <i class="ri-file-add-line me-1"></i> New Rental Contract
            </a>
        @endcan
        @can('create', \App\Models\Vehicle::class)
            <a href="{{ route('vehicles.create') }}" class="ti-btn ti-btn-outline-primary">
                <i class="ri-add-line me-1"></i> Add Vehicle
            </a>
        @endcan
        <a href="{{ route('reports.fleet-utilization') }}" class="ti-btn ti-btn-outline-primary">
            <i class="ri-bar-chart-grouped-line me-1"></i> Fleet Report
        </a>
        <a href="{{ route('reports.revenue') }}" class="ti-btn ti-btn-outline-primary">
            <i class="ri-money-dollar-box-line me-1"></i> Revenue Report
        </a>
    </div>
</div>

@include('partials.alerts')

<div class="grid grid-cols-12 gap-x-6">
    <div class="xxl:col-span-3 md:col-span-6 col-span-12">
        <div class="box">
            <div class="box-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-medium mb-1 text-textmuted">Available Vehicles</p>
                        <h4 class="mb-0 font-semibold">{{ $metrics['available_vehicles'] }} / {{ $metrics['total_vehicles'] }}</h4>
                    </div>
                    <div class="avatar !h-[2.75rem] !w-[2.75rem] rounded-md bg-success/10 text-success flex items-center justify-center">
                        <i class="ri-roadster-line text-xl"></i>
                    </div>
                </div>
                <div class="mt-2 text-xs text-textmuted">
                    {{ $metrics['rented_vehicles'] }} rented &middot; {{ $metrics['maintenance_vehicles'] }} maintenance
                </div>
            </div>
        </div>
    </div>

    <div class="xxl:col-span-3 md:col-span-6 col-span-12">
        <div class="box">
            <div class="box-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-medium mb-1 text-textmuted">Rental Contracts</p>
                        <h4 class="mb-0 font-semibold">{{ $metrics['active_rentals'] }} Active</h4>
                    </div>
                    <div class="avatar !h-[2.75rem] !w-[2.75rem] rounded-md bg-primary/10 text-primary flex items-center justify-center">
                        <i class="ri-file-list-3-line text-xl"></i>
                    </div>
                </div>
                <div class="mt-2 text-xs text-textmuted">
                    {{ $metrics['pending_rentals'] }} pending &middot; <a href="{{ route('rentals.index') }}" class="text-primary underline">Manage contracts</a>
                </div>
            </div>
        </div>
    </div>

    <div class="xxl:col-span-3 md:col-span-6 col-span-12">
        <div class="box">
            <div class="box-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-medium mb-1 text-textmuted">Registered Customers</p>
                        <h4 class="mb-0 font-semibold">{{ $metrics['total_customers'] }}</h4>
                    </div>
                    <div class="avatar !h-[2.75rem] !w-[2.75rem] rounded-md bg-info/10 text-info flex items-center justify-center">
                        <i class="ri-user-star-line text-xl"></i>
                    </div>
                </div>
                <div class="mt-2 text-xs text-textmuted">
                    <a href="{{ route('customers.index') }}" class="text-primary underline">View customers</a> &middot; {{ $metrics['total_categories'] }} vehicle classes
                </div>
            </div>
        </div>
    </div>

    <div class="xxl:col-span-3 md:col-span-6 col-span-12">
        <div class="box">
            <div class="box-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-medium mb-1 text-textmuted">Daily Ready Potential</p>
                        <h4 class="mb-0 font-semibold">PHP {{ number_format($metrics['daily_fleet_potential'], 2) }}</h4>
                    </div>
                    <div class="avatar !h-[2.75rem] !w-[2.75rem] rounded-md bg-warning/10 text-warning flex items-center justify-center">
                        <i class="ri-money-dollar-circle-line text-xl"></i>
                    </div>
                </div>
                <div class="mt-2 text-xs text-textmuted">
                    {{ $metrics['active_users'] }} active users &middot; Role: <strong class="uppercase">{{ auth()->user()?->role }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Total Revenue stat (Member 3 — Payment system) --}}
<div class="grid grid-cols-12 gap-x-6 mt-2">
    <div class="xxl:col-span-4 md:col-span-6 col-span-12">
        <div class="box border-l-4 border-success">
            <div class="box-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-medium mb-1 text-textmuted">Total Revenue Collected</p>
                        <h4 class="mb-0 font-semibold text-success">PHP {{ number_format($metrics['total_revenue'], 2) }}</h4>
                    </div>
                    <div class="avatar !h-[2.75rem] !w-[2.75rem] rounded-md bg-success/10 text-success flex items-center justify-center">
                        <i class="ri-money-dollar-box-line text-xl"></i>
                    </div>
                </div>
                <div class="mt-2 text-xs text-textmuted">
                    Settled payments &middot; <a href="{{ route('reports.revenue') }}" class="text-primary underline">View Revenue Report</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-12 gap-x-6 mt-2">
    <div class="xl:col-span-8 col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Fleet Inventory Snapshot</div>
                <a href="{{ route('vehicles.index') }}" class="ti-btn ti-btn-sm ti-btn-outline-primary">View All Vehicles</a>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>Plate No.</th>
                                <th>Vehicle</th>
                                <th>Category</th>
                                <th>Daily Rate</th>
                                <th>Odometer</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentVehicles as $vehicle)
                                @php
                                    $badgeClass = match ($vehicle->status) {
                                        'available' => 'bg-success/10 text-success',
                                        'rented' => 'bg-primary/10 text-primary',
                                        'maintenance' => 'bg-warning/10 text-warning',
                                        default => 'bg-danger/10 text-danger',
                                    };
                                @endphp
                                <tr>
                                    <td class="font-semibold">
                                        <a href="{{ route('vehicles.show', $vehicle) }}" class="text-primary hover:underline">
                                            {{ $vehicle->plate_number }}
                                        </a>
                                    </td>
                                    <td>{{ $vehicle->year }} {{ $vehicle->brand }} {{ $vehicle->model }}</td>
                                    <td>{{ $vehicle->category?->name ?? '—' }}</td>
                                    <td>PHP {{ number_format((float) $vehicle->daily_rate, 2) }}</td>
                                    <td>{{ number_format((int) $vehicle->odometer_km) }} km</td>
                                    <td><span class="badge {{ $badgeClass }} uppercase">{{ $vehicle->status }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-textmuted">No vehicles added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="xl:col-span-4 col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Fleet by Category</div>
                <a href="{{ route('vehicle-categories.index') }}" class="ti-btn ti-btn-sm ti-btn-outline-secondary">Manage</a>
            </div>
            <div class="box-body">
                <ul class="space-y-3 mb-0">
                    @forelse ($categories as $category)
                        <li class="border-b border-defaultborder pb-2 last:border-0 flex justify-between items-center text-sm">
                            <div>
                                <div class="font-semibold">{{ $category->name }}</div>
                                <div class="text-xs text-textmuted">PHP {{ number_format((float) $category->default_daily_rate, 2) }}/day</div>
                            </div>
                            <span class="badge bg-primary/10 text-primary">{{ $category->vehicles_count }} units</span>
                        </li>
                    @empty
                        <li class="text-center text-textmuted text-sm py-3">No categories configured yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
<div class="grid grid-cols-12 gap-x-6 mt-2">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Recent Rental Contracts</div>
                <a href="{{ route('rentals.index') }}" class="ti-btn ti-btn-sm ti-btn-outline-primary">View All Contracts</a>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>Contract Code</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Period</th>
                                <th>Policy</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentContracts as $contract)
                                @php
                                    $contractBadge = match ($contract->status) {
                                        'pending' => 'bg-warning/10 text-warning',
                                        'active' => 'bg-primary/10 text-primary',
                                        'returned' => 'bg-info/10 text-info',
                                        'completed' => 'bg-success/10 text-success',
                                        default => 'bg-danger/10 text-danger',
                                    };
                                @endphp
                                <tr>
                                    <td class="font-semibold">
                                        <a href="{{ route('rentals.show', $contract) }}" class="text-primary hover:underline">
                                            {{ $contract->contract_code }}
                                        </a>
                                    </td>
                                    <td>{{ $contract->customer?->full_name ?? '—' }}</td>
                                    <td>{{ $contract->vehicle?->plate_number ?? '—' }}</td>
                                    <td>{{ $contract->start_date?->format('M d, Y') }} &rarr; {{ $contract->expected_return_date?->format('M d, Y') }}</td>
                                    <td>{{ $contract->rate_policy_type }}</td>
                                    <td>PHP {{ number_format((float) $contract->total_amount, 2) }}</td>
                                    <td><span class="badge {{ $contractBadge }} uppercase">{{ $contract->status }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-textmuted">No rental contracts recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
