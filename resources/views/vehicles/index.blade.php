@extends('layouts.master')

@section('title', 'VRMS | Fleet Vehicles')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title">Fleet &amp; Vehicle Inventory</div>
                    <p class="text-[0.75rem] mb-0 text-textmuted">Track vehicle availability, odometer readings, daily rates, and maintenance state.</p>
                </div>
                @can('create', \App\Models\Vehicle::class)
                    <a href="{{ route('vehicles.create') }}" class="ti-btn ti-btn-primary-full !text-white">
                        <i class="ri-add-line me-1"></i> Add Vehicle
                    </a>
                @endcan
            </div>

            <div class="box-body">
                @include('partials.alerts')

                <form method="GET" action="{{ route('vehicles.index') }}" class="grid grid-cols-12 gap-3 mb-5">
                    <div class="md:col-span-4 col-span-12">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search plate number, brand, or model...">
                    </div>
                    <div class="md:col-span-3 col-span-6">
                        <select name="category_id" class="form-control">
                            <option value="">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $category->id === $categoryId)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-3 col-span-6">
                        <select name="status" class="form-control">
                            <option value="">All Statuses</option>
                            @foreach (\App\Models\Vehicle::statuses() as $itemStatus)
                                <option value="{{ $itemStatus }}" @selected($status === $itemStatus)>{{ ucfirst($itemStatus) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2 col-span-12 flex gap-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white w-full">Filter</button>
                        <a href="{{ route('vehicles.index') }}" class="ti-btn ti-btn-light">Reset</a>
                    </div>
                </form>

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
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($vehicles as $vehicle)
                                @php
                                    $badgeClass = match ($vehicle->status) {
                                        'available' => 'bg-success/10 text-success',
                                        'rented' => 'bg-primary/10 text-primary',
                                        'maintenance' => 'bg-warning/10 text-warning',
                                        default => 'bg-danger/10 text-danger',
                                    };
                                @endphp
                                <tr>
                                    <td class="font-semibold">{{ $vehicle->plate_number }}</td>
                                    <td>{{ $vehicle->year }} {{ $vehicle->brand }} {{ $vehicle->model }}</td>
                                    <td>{{ $vehicle->category?->name ?? '—' }}</td>
                                    <td>PHP {{ number_format((float) $vehicle->daily_rate, 2) }}</td>
                                    <td>{{ number_format((int) $vehicle->odometer_km) }} km</td>
                                    <td><span class="badge {{ $badgeClass }} uppercase">{{ $vehicle->status }}</span></td>
                                    <td>
                                        <div class="flex gap-2">
                                            <a href="{{ route('vehicles.show', $vehicle) }}" class="ti-btn ti-btn-sm ti-btn-light">View</a>
                                            @can('update', $vehicle)
                                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="ti-btn ti-btn-sm ti-btn-primary">Edit</a>
                                            @endcan
                                            @can('delete', $vehicle)
                                                <form method="POST" action="{{ route('vehicles.destroy', $vehicle) }}" onsubmit="return confirm('Delete vehicle {{ $vehicle->plate_number }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="ti-btn ti-btn-sm ti-btn-danger"><i class="ri-delete-bin-7-line"></i></button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-textmuted">No vehicles match your filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $vehicles->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
