@extends('layouts.master')

@section('title', 'VRMS | Rental Contracts')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title">Rental Contracts</div>
                    <p class="text-[0.75rem] mb-0 text-textmuted">Manage bookings, vehicle checkouts, rate policies, and pending contract cancellations.</p>
                </div>
                @can('create', \App\Models\RentalContract::class)
                    <a href="{{ route('rentals.create') }}" class="ti-btn ti-btn-primary-full !text-white">
                        <i class="ri-file-add-line me-1"></i> New Rental Contract
                    </a>
                @endcan
            </div>

            <div class="box-body">
                @include('partials.alerts')

                <form method="GET" action="{{ route('rentals.index') }}" class="grid grid-cols-12 gap-3 mb-5">
                    <div class="md:col-span-6 col-span-12">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search contract code, customer name, or plate number...">
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <select name="status" class="form-control">
                            <option value="">All Contract Statuses</option>
                            @foreach (\App\Models\RentalContract::statuses() as $itemStatus)
                                <option value="{{ $itemStatus }}" @selected($status === $itemStatus)>{{ ucfirst($itemStatus) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2 col-span-12 flex gap-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white w-full">Filter</button>
                        <a href="{{ route('rentals.index') }}" class="ti-btn ti-btn-light">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>Contract Code</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Dates</th>
                                <th>Rate Policy</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($contracts as $contract)
                                @php
                                    $badgeClass = match ($contract->status) {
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
                                    <td>
                                        <div>{{ $contract->vehicle?->plate_number ?? '—' }}</div>
                                        <div class="text-xs text-textmuted">{{ $contract->vehicle?->brand }} {{ $contract->vehicle?->model }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $contract->start_date?->format('M d, Y H:i') }}</div>
                                        <div class="text-xs text-textmuted">Due: {{ $contract->expected_return_date?->format('M d, Y H:i') }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $contract->rate_policy_type }}</div>
                                        @if ((float) $contract->discount_amount > 0)
                                            <div class="text-xs text-success">-PHP {{ number_format((float) $contract->discount_amount, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="font-semibold">PHP {{ number_format((float) $contract->total_amount, 2) }}</td>
                                    <td><span class="badge {{ $badgeClass }} uppercase">{{ $contract->status }}</span></td>
                                    <td>
                                        <a href="{{ route('rentals.show', $contract) }}" class="ti-btn ti-btn-sm ti-btn-light">Manage</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-textmuted">No rental contracts found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $contracts->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
