@extends('layouts.master')

@section('title', 'VRMS | Contract ' . $contract->contract_code)

@section('contents')
@php
    $badgeClass = match ($contract->status) {
        'pending' => 'df-badge-warning',
        'active' => 'df-badge-primary',
        'returned' => 'df-badge-info',
        'completed' => 'df-badge-success',
        default => 'df-badge-danger',
    };
    $remainingBalance = $contract->getRemainingBalance();
    $paidAmount = $contract->getPaidAmount();
    $selectedMethod = old('payment_method', array_key_first($paymentMethods) ?? \App\Models\Payment::METHOD_CASH);
@endphp

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-3 mb-1">
            <h1 class="text-[1.45rem] font-bold mb-0">Contract {{ $contract->contract_code }}</h1>
            <span class="badge {{ $badgeClass }}">
                <span class="df-pill-dot"></span>
                {{ ucfirst($contract->status) }}
            </span>
        </div>
        <p class="text-[0.82rem] mb-0" style="color: var(--df-text-muted);">
            {{ $contract->rate_policy_type }} &middot; Processed by {{ $contract->processedBy?->name ?? 'System' }}
        </p>
    </div>
    <div class="shrink-0">
        <a href="{{ route('rentals.index') }}" class="ti-btn ti-btn-outline-primary">
            <i class="ri-arrow-left-line"></i> Back to Contracts
        </a>
    </div>
</div>

@include('partials.alerts')

{{-- 3-Column Contract Context Summary --}}
<div class="grid grid-cols-12 gap-5 mb-5">
    <div class="md:col-span-4 col-span-12">
        <div class="box !mb-0 h-full">
            <div class="box-body">
                <div class="text-[0.68rem] font-bold uppercase tracking-wider mb-1.5" style="color: var(--df-text-muted);">Customer</div>
                <div class="text-[1rem] font-bold mb-1">
                    <a href="{{ route('customers.show', $contract->customer) }}" class="hover:underline" style="color: var(--df-indigo);">
                        {{ $contract->customer->full_name }}
                    </a>
                </div>
                <div class="text-xs mb-1" style="color: var(--df-text-secondary);">{{ $contract->customer->email }} &middot; {{ $contract->customer->phone }}</div>
                <div class="text-xs font-medium" style="color: var(--df-text-muted);">License: {{ $contract->customer->license_number }} (Exp: {{ $contract->customer->license_expiry?->format('Y-m-d') }})</div>
            </div>
        </div>
    </div>

    <div class="md:col-span-4 col-span-12">
        <div class="box !mb-0 h-full">
            <div class="box-body">
                <div class="text-[0.68rem] font-bold uppercase tracking-wider mb-1.5" style="color: var(--df-text-muted);">Vehicle</div>
                <div class="text-[1rem] font-bold mb-1">
                    <a href="{{ route('vehicles.show', $contract->vehicle) }}" class="hover:underline" style="color: var(--df-indigo);">
                        {{ $contract->vehicle->display_name }}
                    </a>
                </div>
                <div class="text-xs mb-1" style="color: var(--df-text-secondary);">Category: {{ $contract->vehicle->category?->name }} (Late Fee: PHP {{ number_format((float) ($contract->vehicle->category?->late_fee_per_hour ?? 0), 2) }}/hr)</div>
                <div class="text-xs font-medium df-num" style="color: var(--df-text-muted);">Pickup Odometer: {{ number_format((int) $contract->pickup_odometer_km) }} km</div>
            </div>
        </div>
    </div>

    <div class="md:col-span-4 col-span-12">
        <div class="box !mb-0 h-full">
            <div class="box-body">
                <div class="text-[0.68rem] font-bold uppercase tracking-wider mb-1.5" style="color: var(--df-text-muted);">Schedule &amp; Duration</div>
                <div class="text-[1rem] font-bold mb-1">{{ $contract->getRentalDays() }} Rental Day(s)</div>
                <div class="text-xs mb-1" style="color: var(--df-text-secondary);">Start: {{ $contract->start_date?->format('M d, Y H:i') }} &middot; Due: {{ $contract->expected_return_date?->format('M d, Y H:i') }}</div>
                @if ($contract->actual_return_date)
                    <div class="text-xs font-semibold" style="color: var(--df-emerald);">Actual Return: {{ $contract->actual_return_date->format('M d, Y H:i') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- 4-Column Financial Breakdown Strip --}}
<div class="grid grid-cols-12 gap-5 mb-6">
    <div class="md:col-span-3 col-span-6">
        <div class="box !mb-0">
            <div class="box-body !py-4">
                <div class="text-xs font-medium mb-1" style="color: var(--df-text-muted);">Subtotal</div>
                <div class="text-[1.25rem] font-bold df-num">PHP {{ number_format((float) $contract->subtotal_amount, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="md:col-span-3 col-span-6">
        <div class="box !mb-0">
            <div class="box-body !py-4">
                <div class="text-xs font-medium mb-1" style="color: var(--df-text-muted);">Policy Discount</div>
                <div class="text-[1.25rem] font-bold df-num" style="color: var(--df-emerald);">-PHP {{ number_format((float) $contract->discount_amount, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="md:col-span-3 col-span-6">
        <div class="box !mb-0">
            <div class="box-body !py-4">
                <div class="text-xs font-medium mb-1" style="color: var(--df-text-muted);">Penalties (Late + Damage)</div>
                <div class="text-[1.25rem] font-bold df-num" style="color: var(--df-amber);">PHP {{ number_format((float) $contract->penalty_amount, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="md:col-span-3 col-span-6">
        <div class="box df-tile-indigo !mb-0">
            <div class="box-body !py-4">
                <div class="text-xs font-semibold mb-1" style="color: var(--df-indigo);">
                    {{ $remainingBalance > 0.009 ? 'Remaining Balance Due' : 'Total Contract Amount' }}
                </div>
                <div class="text-[1.25rem] font-bold df-num" style="color: var(--df-indigo);">
                    PHP {{ number_format($remainingBalance > 0.009 ? $remainingBalance : (float) $contract->total_amount, 2) }}
                </div>
                <div class="text-[0.7rem] mt-0.5 df-num" style="color: var(--df-text-secondary);">
                    Total: PHP {{ number_format((float) $contract->total_amount, 2) }} &middot; Paid: PHP {{ number_format($paidAmount, 2) }}
                </div>
            </div>
        </div>
    </div>
</div>

@if ($contract->status === \App\Models\RentalContract::STATUS_CANCELLED && $contract->cancellation_reason)
    <div class="mb-6 rounded-xl border px-4 py-3 text-sm" style="background-color: var(--df-danger-soft); border-color: rgba(220, 38, 38, 0.25); color: var(--df-danger);">
        <strong>Cancellation Reason:</strong> {{ $contract->cancellation_reason }}
    </div>
@endif

@if ($contract->status === \App\Models\RentalContract::STATUS_PENDING)
    <div class="grid grid-cols-12 gap-5 mb-6">
        @can('checkout', $contract)
            <div class="md:col-span-6 col-span-12">
                <div class="box !mb-0 h-full">
                    <div class="box-header">
                        <div class="box-title">Checkout Vehicle</div>
                    </div>
                    <div class="box-body">
                        <p class="text-xs mb-4" style="color: var(--df-text-muted);">
                            Checking out transitions this contract to <strong>Active</strong> and marks vehicle <strong>{{ $contract->vehicle->plate_number }}</strong> as <strong>Rented</strong>.
                        </p>
                        <form method="POST" action="{{ route('rentals.checkout', $contract) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="pickup_odometer_km" class="form-label">Confirm Pickup Odometer (km)</label>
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
                </div>
            </div>
        @endcan

        @can('cancel', $contract)
            <div class="md:col-span-6 col-span-12">
                <div class="box !mb-0 h-full" style="border-color: rgba(220, 38, 38, 0.25) !important;">
                    <div class="box-header">
                        <div class="box-title" style="color: var(--df-danger) !important;">Cancel Pending Contract</div>
                    </div>
                    <div class="box-body">
                        <p class="text-xs mb-4" style="color: var(--df-text-muted);">
                            Contracts may only be cancelled while in <strong>Pending</strong> status before handover (and with no unrefunded payments).
                        </p>
                        <form method="POST" action="{{ route('rentals.cancel', $contract) }}" class="space-y-3" data-confirm="Cancel contract {{ $contract->contract_code }}?">
                            @csrf
                            <div>
                                <label for="cancellation_reason" class="form-label">Cancellation Reason</label>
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
                            <button type="submit" class="ti-btn ti-btn-danger">
                                <i class="ri-close-circle-line me-1"></i> Cancel Contract
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endcan
    </div>
@endif

@if ($contract->status === \App\Models\RentalContract::STATUS_ACTIVE)
    @can('processReturn', $contract)
        <div class="box mb-6" style="border-color: rgba(79, 70, 229, 0.35) !important;">
            <div class="box-header">
                <div>
                    <div class="box-title">Process Vehicle Return &amp; Inspection</div>
                    <p class="text-xs mb-0 mt-1" style="color: var(--df-text-muted);">
                        Late fees compute automatically at <strong>PHP {{ number_format((float) ($contract->vehicle->category?->late_fee_per_hour ?? 0), 2) }}/hour</strong> past {{ $contract->expected_return_date?->format('M d, Y H:i') }}.
                        <strong>Major Damage</strong> moves the vehicle to <strong>Maintenance</strong>; otherwise it returns to <strong>Available</strong>.
                    </p>
                </div>
            </div>
            <div class="box-body">
                <form method="POST" action="{{ route('rentals.return', $contract) }}" class="grid grid-cols-12 gap-4">
                    @csrf
                    <div class="md:col-span-4 col-span-12">
                        <label for="actual_return_date" class="form-label">Actual Return Date &amp; Time</label>
                        <input
                            type="datetime-local"
                            name="actual_return_date"
                            id="actual_return_date"
                            value="{{ old('actual_return_date', now()->format('Y-m-d\TH:i')) }}"
                            class="form-control"
                            required
                        >
                    </div>

                    <div class="md:col-span-4 col-span-12">
                        <label for="return_odometer_km" class="form-label">Return Odometer (km &ge; {{ number_format((int) $contract->pickup_odometer_km) }})</label>
                        <input
                            type="number"
                            name="return_odometer_km"
                            id="return_odometer_km"
                            min="{{ (int) $contract->pickup_odometer_km }}"
                            value="{{ old('return_odometer_km', (int) $contract->pickup_odometer_km) }}"
                            class="form-control"
                            required
                        >
                    </div>

                    <div class="md:col-span-4 col-span-12">
                        <label for="fuel_level" class="form-label">Fuel Level</label>
                        <select name="fuel_level" id="fuel_level" class="form-control" required>
                            @foreach (\App\Models\ReturnInspection::fuelLevels() as $fuel)
                                <option value="{{ $fuel }}" @selected(old('fuel_level', \App\Models\ReturnInspection::FUEL_FULL) === $fuel)>
                                    {{ ucwords(str_replace('_', ' ', $fuel)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-4 col-span-12">
                        <label for="condition_status" class="form-label">Condition Status</label>
                        <select name="condition_status" id="condition_status" class="form-control" required>
                            @foreach (\App\Models\ReturnInspection::conditionStatuses() as $condition)
                                <option value="{{ $condition }}" @selected(old('condition_status', \App\Models\ReturnInspection::CONDITION_GOOD) === $condition)>
                                    {{ ucwords(str_replace('_', ' ', $condition)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-4 col-span-12">
                        <label for="damage_fee" class="form-label">Damage Fee (PHP)</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            name="damage_fee"
                            id="damage_fee"
                            value="{{ old('damage_fee', '0.00') }}"
                            class="form-control"
                        >
                    </div>

                    <div class="md:col-span-4 col-span-12">
                        <label for="damage_notes" class="form-label">Inspection / Damage Notes</label>
                        <input
                            type="text"
                            name="damage_notes"
                            id="damage_notes"
                            value="{{ old('damage_notes') }}"
                            class="form-control"
                            placeholder="Optional remarks on exterior, tires, or interior"
                        >
                    </div>

                    <div class="col-span-12">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white">
                            <i class="ri-car-washing-line me-1"></i> Complete Return Inspection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endif

{{-- Split Row: Return Inspection Summary & Record Payment Form --}}
@php
    $canShowPaymentForm = $contract->status !== \App\Models\RentalContract::STATUS_CANCELLED
        && $contract->status !== \App\Models\RentalContract::STATUS_COMPLETED
        && $remainingBalance > 0.009
        && auth()->user()?->can('recordPayment', $contract);
@endphp

@if ($contract->returnInspection || $canShowPaymentForm)
    <div class="grid grid-cols-12 gap-5 mb-6">
        @if ($contract->returnInspection)
            @php
                $inspection = $contract->returnInspection;
                $conditionBadge = match ($inspection->condition_status) {
                    'good' => 'df-badge-success',
                    'minor_damage' => 'df-badge-warning',
                    default => 'df-badge-danger',
                };
            @endphp
            <div class="{{ $canShowPaymentForm ? 'xl:col-span-6' : 'col-span-12' }} col-span-12">
                <div class="box !mb-0 h-full">
                    <div class="box-header flex flex-wrap justify-between items-center gap-2">
                        <div class="box-title">Return Inspection Report</div>
                        <span class="badge {{ $conditionBadge }}">
                            <span class="df-pill-dot"></span>
                            {{ ucwords(str_replace('_', ' ', $inspection->condition_status)) }}
                        </span>
                    </div>
                    <div class="box-body">
                        <div class="grid grid-cols-12 gap-3 text-sm mb-3">
                            <div class="md:col-span-4 col-span-12 p-3 rounded-xl" style="background-color: var(--df-subtle);">
                                <div class="text-[0.72rem] mb-0.5" style="color: var(--df-text-muted);">Return Odometer</div>
                                <div class="font-bold df-num">{{ number_format((int) $inspection->return_odometer_km) }} km</div>
                                <div class="text-[0.72rem] mt-0.5" style="color: var(--df-text-secondary);">Fuel: {{ ucwords(str_replace('_', ' ', $inspection->fuel_level)) }}</div>
                            </div>
                            <div class="md:col-span-4 col-span-6 p-3 rounded-xl" style="background-color: var(--df-subtle);">
                                <div class="text-[0.72rem] mb-0.5" style="color: var(--df-text-muted);">Late Penalty ({{ $inspection->late_hours }} hr)</div>
                                <div class="font-bold df-num" style="color: var(--df-amber);">PHP {{ number_format((float) $inspection->late_fee, 2) }}</div>
                                <div class="text-[0.72rem] mt-0.5" style="color: var(--df-text-secondary);">{{ $inspection->inspectedBy?->name ?? 'System' }}</div>
                            </div>
                            <div class="md:col-span-4 col-span-6 p-3 rounded-xl" style="background-color: var(--df-subtle);">
                                <div class="text-[0.72rem] mb-0.5" style="color: var(--df-text-muted);">Damage Fee</div>
                                <div class="font-bold df-num" style="color: var(--df-danger);">PHP {{ number_format((float) $inspection->damage_fee, 2) }}</div>
                                <div class="text-[0.72rem] mt-0.5" style="color: var(--df-text-secondary);">{{ $inspection->inspected_at?->format('M d, Y H:i') }}</div>
                            </div>
                        </div>
                        @if ($inspection->damage_notes)
                            <div class="text-xs pt-2 border-t" style="border-color: var(--df-border); color: var(--df-text-secondary);">
                                <strong>Inspection Notes:</strong> {{ $inspection->damage_notes }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($canShowPaymentForm)
            <div class="{{ $contract->returnInspection ? 'xl:col-span-6' : 'col-span-12' }} col-span-12">
                <div class="box df-payment-card !mb-0 h-full">
                    <div class="box-header">
                        <div>
                            <div class="box-title">Record Payment</div>
                            <p class="text-xs mb-0 mt-0.5" style="color: var(--df-text-muted);">
                                Remaining balance due: <strong style="color: var(--df-emerald);">PHP {{ number_format($remainingBalance, 2) }}</strong>. Settling a returned contract completes it automatically.
                            </p>
                        </div>
                    </div>
                    <div class="box-body">
                        <form method="POST" action="{{ route('rentals.payments.store', $contract) }}" class="grid grid-cols-12 gap-3.5" id="payment-form">
                            @csrf
                            <div class="md:col-span-4 col-span-12">
                                <label for="payment_method" class="form-label">Payment Method</label>
                                <select name="payment_method" id="payment_method" class="form-control" required>
                                    @foreach ($paymentMethods as $code => $label)
                                        <option value="{{ $code }}" @selected($selectedMethod === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="md:col-span-4 col-span-12">
                                <label for="amount" class="form-label">Amount (PHP)</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    max="{{ number_format($remainingBalance, 2, '.', '') }}"
                                    name="amount"
                                    id="amount"
                                    value="{{ old('amount', number_format($remainingBalance, 2, '.', '')) }}"
                                    class="form-control df-num"
                                    required
                                >
                            </div>

                            <div class="md:col-span-4 col-span-12 payment-fields" data-method="cash">
                                <label for="cash_tendered" class="form-label">Cash Tendered</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    name="cash_tendered"
                                    id="cash_tendered"
                                    value="{{ old('cash_tendered', number_format($remainingBalance, 2, '.', '')) }}"
                                    class="form-control df-num"
                                >
                            </div>

                            <div class="md:col-span-6 col-span-12 payment-fields hidden" data-method="bank_transfer">
                                <label for="bank_name" class="form-label">Bank Name</label>
                                <input
                                    type="text"
                                    name="bank_name"
                                    id="bank_name"
                                    value="{{ old('bank_name') }}"
                                    class="form-control"
                                    placeholder="e.g. BDO, BPI, UnionBank"
                                >
                            </div>

                            <div class="md:col-span-6 col-span-12 payment-fields hidden" data-method="bank_transfer">
                                <label for="transfer_reference" class="form-label">Transfer Reference No.</label>
                                <input
                                    type="text"
                                    name="transfer_reference"
                                    id="transfer_reference"
                                    value="{{ old('transfer_reference') }}"
                                    class="form-control"
                                    placeholder="Min. 5 characters"
                                >
                            </div>

                            <div class="md:col-span-6 col-span-12 payment-fields hidden" data-method="card">
                                <label for="card_last_four" class="form-label">Card Last 4 Digits</label>
                                <input
                                    type="text"
                                    name="card_last_four"
                                    id="card_last_four"
                                    maxlength="4"
                                    value="{{ old('card_last_four') }}"
                                    class="form-control"
                                    placeholder="e.g. 4242"
                                >
                            </div>

                            <div class="md:col-span-6 col-span-12 payment-fields hidden" data-method="card">
                                <label for="approval_code" class="form-label">Terminal Approval Code</label>
                                <input
                                    type="text"
                                    name="approval_code"
                                    id="approval_code"
                                    value="{{ old('approval_code') }}"
                                    class="form-control"
                                    placeholder="e.g. APPR8812"
                                >
                            </div>

                            <div class="col-span-12 pt-1">
                                <button type="submit" class="ti-btn ti-btn-success-full !text-white">
                                    <i class="ri-secure-payment-line me-1"></i> Record Payment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endif

{{-- Payment Ledger --}}
<div class="box !mb-0">
    <div class="box-header flex flex-wrap justify-between items-center gap-2">
        <div class="box-title">Payment Ledger</div>
        <span class="text-xs font-semibold df-num" style="color: var(--df-emerald);">
            Total Paid: PHP {{ number_format($paidAmount, 2) }} of PHP {{ number_format((float) $contract->total_amount, 2) }}
        </span>
    </div>
    <div class="box-body">
        <div class="table-responsive">
            <table class="table ti-custom-table w-full text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Date Paid</th>
                        <th>Method</th>
                        <th>Reference No.</th>
                        <th>Amount</th>
                        <th>Recorded By</th>
                        <th>Status</th>
                        @if (auth()->user()?->isAdmin())
                            <th>Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contract->payments as $payment)
                        <tr>
                            <td style="color: var(--df-text-secondary);">{{ $payment->paid_at?->format('M d, Y H:i') }}</td>
                            <td class="uppercase font-medium text-xs">{{ str_replace('_', ' ', $payment->payment_method) }}</td>
                            <td class="font-semibold">{{ $payment->reference_number ?? '—' }}</td>
                            <td class="font-semibold df-num">PHP {{ number_format((float) $payment->amount, 2) }}</td>
                            <td style="color: var(--df-text-secondary);">{{ $payment->recordedBy?->name ?? 'System' }}</td>
                            <td>
                                <span class="badge {{ $payment->isPaid() ? 'df-badge-success' : 'df-badge-danger' }}">
                                    <span class="df-pill-dot"></span>
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </td>
                            @if (auth()->user()?->isAdmin())
                                <td>
                                    @if ($payment->isPaid())
                                        <form method="POST" action="{{ route('payments.refund', $payment) }}" class="flex items-center gap-2" data-confirm="Refund payment {{ $payment->reference_number }}?">
                                            @csrf
                                            <input type="text" name="refund_reason" class="form-control !py-1.5 !text-xs !w-44" placeholder="Refund reason" required>
                                            <button type="submit" class="ti-btn ti-btn-sm ti-btn-danger">
                                                Refund
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs" style="color: var(--df-text-muted);">Refunded</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()?->isAdmin() ? 7 : 6 }}" class="text-center py-6" style="color: var(--df-text-muted);">
                                No payments recorded for this contract yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const methodSelect = document.getElementById('payment_method');
    if (!methodSelect) {
        return;
    }

    function syncPaymentFields() {
        const selected = methodSelect.value;
        document.querySelectorAll('.payment-fields').forEach(function (el) {
            el.classList.toggle('hidden', el.getAttribute('data-method') !== selected);
        });
    }

    methodSelect.addEventListener('change', syncPaymentFields);
    syncPaymentFields();
});
</script>
@endpush
@endsection
