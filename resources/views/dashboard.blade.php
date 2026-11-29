@extends('layouts.master')

@section('title', 'VRMS | Dashboard')

@section('contents')
@php
    $maxCategoryUnits = max(1, (int) ($categories->max('vehicles_count') ?? 1));
@endphp

<div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-6">
    <div class="min-w-0">
        <h1 class="text-[1.45rem] font-bold leading-tight mb-1" style="color: var(--df-text-primary);">Fleet Operations Dashboard</h1>
        <p class="text-[0.84rem] mb-0" style="color: var(--df-text-muted);">Live fleet readiness, active rental contracts, revenue collected, and category breakdown.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="{{ route('reports.fleet-utilization') }}" class="ti-btn ti-btn-outline-primary">
            <i class="ri-bar-chart-grouped-line"></i> Fleet Report
        </a>
        <a href="{{ route('reports.revenue') }}" class="ti-btn ti-btn-outline-primary">
            <i class="ri-money-dollar-box-line"></i> Revenue Report
        </a>
        @can('create', \App\Models\Vehicle::class)
            <a href="{{ route('vehicles.create') }}" class="ti-btn ti-btn-outline-primary">
                <i class="ri-add-line"></i> Add Vehicle
            </a>
        @endcan
        @can('create', \App\Models\RentalContract::class)
            <a href="{{ route('rentals.create') }}" class="ti-btn ti-btn-primary-full">
                <i class="ri-add-line"></i> New Rental Contract
            </a>
        @endcan
    </div>
</div>

@include('partials.alerts')

{{-- 4-Column KPI Bento Row (4 columns from 1024px+ matching Figma 01 · Fleet Operations Dashboard) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="box df-kpi-card !mb-0 h-full">
        <div class="box-body flex flex-col justify-between h-full">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[0.76rem] font-medium mb-1" style="color: var(--df-text-muted);">Available Vehicles</p>
                    <h4 class="text-[1.35rem] font-bold mb-0 df-num">{{ $metrics['available_vehicles'] }} / {{ $metrics['total_vehicles'] }}</h4>
                </div>
                <span class="df-icon-chip df-icon-chip-emerald">
                    <i class="ri-roadster-line text-lg"></i>
                </span>
            </div>
            <div class="mt-3 text-[0.75rem]" style="color: var(--df-text-muted);">
                {{ $metrics['rented_vehicles'] }} rented &middot; {{ $metrics['maintenance_vehicles'] }} maintenance
            </div>
        </div>
    </div>

    <div class="box df-kpi-card !mb-0 h-full">
        <div class="box-body flex flex-col justify-between h-full">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[0.76rem] font-medium mb-1" style="color: var(--df-text-muted);">Active Rentals</p>
                    <h4 class="text-[1.35rem] font-bold mb-0 df-num">{{ $metrics['active_rentals'] }} Active</h4>
                </div>
                <span class="df-icon-chip df-icon-chip-indigo">
                    <i class="ri-file-list-3-line text-lg"></i>
                </span>
            </div>
            <div class="mt-3 text-[0.75rem]" style="color: var(--df-text-muted);">
                {{ $metrics['pending_rentals'] }} pending &middot; {{ $metrics['total_customers'] }} <a href="{{ route('customers.index') }}" class="font-semibold hover:underline" style="color: var(--df-indigo);">customers</a>
            </div>
        </div>
    </div>

    <div class="box df-kpi-card !mb-0 h-full">
        <div class="box-body flex flex-col justify-between h-full">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[0.76rem] font-medium mb-1" style="color: var(--df-text-muted);">Total Revenue Collected</p>
                    <h4 class="text-[1.35rem] font-bold mb-0 df-num truncate" style="color: var(--df-emerald);">PHP {{ number_format($metrics['total_revenue'], 2) }}</h4>
                </div>
                <span class="df-icon-chip df-icon-chip-emerald">
                    <i class="ri-money-dollar-circle-line text-lg"></i>
                </span>
            </div>
            <div class="mt-3 text-[0.75rem]" style="color: var(--df-text-muted);">
                Settled payments &middot; <a href="{{ route('reports.revenue') }}" class="font-semibold hover:underline" style="color: var(--df-indigo);">View report &rarr;</a>
            </div>
        </div>
    </div>

    <div class="box df-kpi-card !mb-0 h-full">
        <div class="box-body flex flex-col justify-between h-full">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[0.76rem] font-medium mb-1" style="color: var(--df-text-muted);">Daily Ready Potential</p>
                    <h4 class="text-[1.35rem] font-bold mb-0 df-num truncate">PHP {{ number_format($metrics['daily_fleet_potential'], 2) }}</h4>
                </div>
                <span class="df-icon-chip df-icon-chip-amber">
                    <i class="ri-flashlight-line text-lg"></i>
                </span>
            </div>
            <div class="mt-3 text-[0.75rem]" style="color: var(--df-text-muted);">
                {{ $metrics['total_categories'] }} vehicle classes &middot; {{ $metrics['active_users'] }} active users
            </div>
        </div>
    </div>
</div>

{{-- Middle 2-Column Bento Row: Fleet Inventory Snapshot + Fleet by Category --}}
<div class="grid grid-cols-12 gap-5 mb-6">
    <div class="xl:col-span-8 col-span-12">
        <div class="box !mb-0 h-full">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Fleet Inventory Snapshot</div>
                <a href="{{ route('vehicles.index') }}" class="text-[0.8rem] font-semibold hover:underline" style="color: var(--df-indigo);">View all vehicles &rarr;</a>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table ti-custom-table w-full mb-0">
                        <thead>
                            <tr>
                                <th>Plate No.</th>
                                <th>Vehicle</th>
                                <th>Daily Rate</th>
                                <th>Odometer</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentVehicles as $vehicle)
                                @php
                                    $badgeClass = match ($vehicle->status) {
                                        'available' => 'df-badge-success',
                                        'rented' => 'df-badge-primary',
                                        'maintenance' => 'df-badge-warning',
                                        default => 'df-badge-danger',
                                    };
                                @endphp
                                <tr>
                                    <td class="font-semibold whitespace-nowrap">
                                        <a href="{{ route('vehicles.show', $vehicle) }}" class="hover:underline" style="color: var(--df-indigo);">
                                            {{ $vehicle->plate_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="font-medium leading-snug">{{ $vehicle->year }} {{ $vehicle->brand }} {{ $vehicle->model }}</div>
                                        <div class="text-[0.72rem]" style="color: var(--df-text-muted);">{{ $vehicle->category?->name ?? '—' }}</div>
                                    </td>
                                    <td class="df-num font-medium whitespace-nowrap">PHP {{ number_format((float) $vehicle->daily_rate, 2) }}</td>
                                    <td class="df-num whitespace-nowrap" style="color: var(--df-text-secondary);">{{ number_format((int) $vehicle->odometer_km) }} km</td>
                                    <td class="whitespace-nowrap">
                                        <span class="badge {{ $badgeClass }}">
                                            <span class="df-pill-dot"></span>
                                            {{ ucfirst($vehicle->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-6" style="color: var(--df-text-muted);">No vehicles added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="xl:col-span-4 col-span-12">
        <div class="box !mb-0 h-full">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Fleet by Category</div>
                <a href="{{ route('vehicle-categories.index') }}" class="text-[0.8rem] font-semibold hover:underline" style="color: var(--df-indigo);">Manage</a>
            </div>
            <div class="box-body">
                <ul class="space-y-4 mb-0 list-none ps-0">
                    @forelse ($categories as $category)
                        @php
                            $barPct = min(100, max(8, (int) round(($category->vehicles_count / $maxCategoryUnits) * 100)));
                        @endphp
                        <li>
                            <div class="flex justify-between items-center mb-1.5 text-sm">
                                <div>
                                    <div class="font-semibold" style="color: var(--df-text-primary);">{{ $category->name }}</div>
                                    <div class="text-[0.74rem] df-num" style="color: var(--df-text-muted);">PHP {{ number_format((float) $category->default_daily_rate, 2) }} / day</div>
                                </div>
                                <span class="badge df-badge-primary">{{ $category->vehicles_count }} {{ $category->vehicles_count === 1 ? 'unit' : 'units' }}</span>
                            </div>
                            <div class="df-progress-track">
                                <div class="df-progress-bar" style="width: {{ $barPct }}%;"></div>
                            </div>
                        </li>
                    @empty
                        <li class="text-center text-sm py-4" style="color: var(--df-text-muted);">No categories configured yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- Bottom Full-Width Table: Recent Rental Contracts --}}
<div class="grid grid-cols-12 gap-5">
    <div class="col-span-12">
        <div class="box !mb-0">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Recent Rental Contracts</div>
                <a href="{{ route('rentals.index') }}" class="text-[0.8rem] font-semibold hover:underline" style="color: var(--df-indigo);">View all contracts &rarr;</a>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table ti-custom-table w-full text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Contract Code</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Period</th>
                                <th>Rate Policy</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentContracts as $contract)
                                @php
                                    $contractBadge = match ($contract->status) {
                                        'pending' => 'df-badge-warning',
                                        'active' => 'df-badge-primary',
                                        'returned' => 'df-badge-info',
                                        'completed' => 'df-badge-success',
                                        default => 'df-badge-danger',
                                    };
                                @endphp
                                <tr>
                                    <td class="font-semibold">
                                        <a href="{{ route('rentals.show', $contract) }}" class="hover:underline" style="color: var(--df-indigo);">
                                            {{ $contract->contract_code }}
                                        </a>
                                    </td>
                                    <td class="font-medium">{{ $contract->customer?->full_name ?? '—' }}</td>
                                    <td style="color: var(--df-text-secondary);">{{ $contract->vehicle?->plate_number ?? '—' }}</td>
                                    <td style="color: var(--df-text-secondary);">{{ $contract->start_date?->format('M d, Y') }} &rarr; {{ $contract->expected_return_date?->format('M d, Y') }}</td>
                                    <td style="color: var(--df-text-secondary);">{{ $contract->rate_policy_type }}</td>
                                    <td class="df-num font-semibold">PHP {{ number_format((float) $contract->total_amount, 2) }}</td>
                                    <td>
                                        <span class="badge {{ $contractBadge }}">
                                            <span class="df-pill-dot"></span>
                                            {{ ucfirst($contract->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-6" style="color: var(--df-text-muted);">No rental contracts recorded yet.</td>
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
