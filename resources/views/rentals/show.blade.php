@extends('layouts.master')

@section('title', 'VRMS | Contract ' . $contract->contract_code)

@section('contents')
@php
    $badgeClass = match ($contract->status) {
        'pending' => 'bg-warning/10 text-warning',
        'active' => 'bg-primary/10 text-primary',
        'returned' => 'bg-info/10 text-info',
        'completed' => 'bg-success/10 text-success',
        default => 'bg-danger/10 text-danger',
    };
@endphp

<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title flex items-center gap-2">
                        <span>Contract {{ $contract->contract_code }}</span>
                        <span class="badge {{ $badgeClass }} uppercase">{{ $contract->status }}</span>
                    </div>
                    <p class="text-xs text-textmuted mb-0">
                        Rate Policy: {{ $contract->rate_policy_type }} &middot; Processed by: {{ $contract->processedBy?->name ?? 'System' }}
                    </p>
                </div>
                <a href="{{ route('rentals.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back to Contracts</a>
            </div>

            <div class="box-body">
                @include('partials.alerts')

                <div class="grid grid-cols-12 gap-4 mb-6">
                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Customer</div>
                        <div class="font-semibold">
                            <a href="{{ route('customers.show', $contract->customer) }}" class="text-primary hover:underline">
                                {{ $contract->customer->full_name }}
                            </a>
                        </div>
                        <div class="text-xs text-textmuted mt-1">{{ $contract->customer->email }} &middot; {{ $contract->customer->phone }}</div>
                        <div class="text-xs text-textmuted">License: {{ $contract->customer->license_number }} (Exp: {{ $contract->customer->license_expiry?->format('Y-m-d') }})</div>
                    </div>

                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Vehicle</div>
                        <div class="font-semibold">
                            <a href="{{ route('vehicles.show', $contract->vehicle) }}" class="text-primary hover:underline">
                                {{ $contract->vehicle->display_name }}
                            </a>
                        </div>
                        <div class="text-xs text-textmuted mt-1">Category: {{ $contract->vehicle->category?->name }}</div>
                        <div class="text-xs text-textmuted">Pickup Odometer: {{ number_format((int) $contract->pickup_odometer_km) }} km</div>
                    </div>

                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Schedule &amp; Duration</div>
                        <div class="text-sm font-semibold">{{ $contract->getRentalDays() }} Day(s)</div>
                        <div class="text-xs text-textmuted mt-1">Start: {{ $contract->start_date?->format('M d, Y H:i') }}</div>
                        <div class="text-xs text-textmuted">Expected Return: {{ $contract->expected_return_date?->format('M d, Y H:i') }}</div>
                        @if ($contract->actual_return_date)
                            <div class="text-xs text-success">Actual Return: {{ $contract->actual_return_date->format('M d, Y H:i') }}</div>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-4 mb-6">
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Subtotal</div>
                        <div class="text-lg font-semibold">PHP {{ number_format((float) $contract->subtotal_amount, 2) }}</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Policy Discount</div>
                        <div class="text-lg font-semibold text-success">-PHP {{ number_format((float) $contract->discount_amount, 2) }}</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Penalties</div>
                        <div class="text-lg font-semibold text-warning">PHP {{ number_format((float) $contract->penalty_amount, 2) }}</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Total Amount (Remaining: PHP {{ number_format($contract->getRemainingBalance(), 2) }})</div>
                        <div class="text-lg font-bold text-primary">PHP {{ number_format((float) $contract->total_amount, 2) }}</div>
                    </div>
                </div>

                @if ($contract->status === \App\Models\RentalContract::STATUS_CANCELLED && $contract->cancellation_reason)
                    <div class="p-4 rounded border border-danger/30 bg-danger/10 text-danger mb-6">
                        <strong>Cancellation Reason:</strong> {{ $contract->cancellation_reason }}
                    </div>
                @endif

                @if ($contract->status === \App\Models\RentalContract::STATUS_PENDING)
                    <div class="grid grid-cols-12 gap-6 mt-4">
                        @can('checkout', $contract)
                            <div class="md:col-span-6 col-span-12 p-4 rounded border border-defaultborder">
                                <h6 class="font-semibold mb-2">Checkout Vehicle</h6>
                                <p class="text-xs text-textmuted mb-3">
                                    Checking out transitions this contract to <strong>Active</strong> and marks vehicle <strong>{{ $contract->vehicle->plate_number }}</strong> as <strong>Rented</strong>.
                                </p>
                                <form method="POST" action="{{ route('rentals.checkout', $contract) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="pickup_odometer_km" class="form-label text-xs">Confirm Pickup Odometer (km)</label>
                                        <input
                                            type="number"
                                            name="pickup_odometer_km"
                                            id="pickup_odometer_km"
                                            min="{{ (int) $contract->vehicle->odometer_km }}"
                                            value="{{ old('pickup_odometer_km', (int) $contract->vehicle->odometer_km) }}"
                                            class="form-control"
                                        >
                                    </div>
                                    <button type="submit" class="ti-btn ti-btn-primary-full !text-white">
                                        <i class="ri-key-2-line me-1"></i> Checkout Vehicle
                                    </button>
                                </form>
                            </div>
                        @endcan

                        @can('cancel', $contract)
                            <div class="md:col-span-6 col-span-12 p-4 rounded border border-danger/30">
                                <h6 class="font-semibold text-danger mb-2">Cancel Pending Contract</h6>
                                <p class="text-xs text-textmuted mb-3">
                                    Contracts may only be cancelled while in <strong>Pending</strong> status before vehicle handover.
                                </p>
                                <form method="POST" action="{{ route('rentals.cancel', $contract) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="cancellation_reason" class="form-label text-xs">Cancellation Reason</label>
                                        <input
                                            type="text"
                                            name="cancellation_reason"
                                            id="cancellation_reason"
                                            value="{{ old('cancellation_reason') }}"
                                            class="form-control"
                                            placeholder="e.g. Customer rescheduled trip"
                                            required
                                        >
                                    </div>
                                    <button type="submit" class="ti-btn ti-btn-danger" onclick="return confirm('Cancel contract {{ $contract->contract_code }}?');">
                                        <i class="ri-close-circle-line me-1"></i> Cancel Contract
                                    </button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
