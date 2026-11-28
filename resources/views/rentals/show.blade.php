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
    $remainingBalance = $contract->getRemainingBalance();
    $paidAmount = $contract->getPaidAmount();
    $selectedMethod = old('payment_method', array_key_first($paymentMethods) ?? \App\Models\Payment::METHOD_CASH);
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
                        <div class="text-xs text-textmuted mt-1">Category: {{ $contract->vehicle->category?->name }} (Late Fee: PHP {{ number_format((float) ($contract->vehicle->category?->late_fee_per_hour ?? 0), 2) }}/hr)</div>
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
                        <div class="text-xs text-textmuted">Penalties (Late + Damage)</div>
                        <div class="text-lg font-semibold text-warning">PHP {{ number_format((float) $contract->penalty_amount, 2) }}</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Total (Paid: PHP {{ number_format($paidAmount, 2) }} &middot; Bal: PHP {{ number_format($remainingBalance, 2) }})</div>
                        <div class="text-lg font-bold text-primary">PHP {{ number_format((float) $contract->total_amount, 2) }}</div>
                    </div>
                </div>

                @if ($contract->status === \App\Models\RentalContract::STATUS_CANCELLED && $contract->cancellation_reason)
                    <div class="p-4 rounded border border-danger/30 bg-danger/10 text-danger mb-6">
                        <strong>Cancellation Reason:</strong> {{ $contract->cancellation_reason }}
                    </div>
                @endif

                @if ($contract->status === \App\Models\RentalContract::STATUS_PENDING)
                    <div class="grid grid-cols-12 gap-6 mt-4 mb-6">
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

                @if ($contract->status === \App\Models\RentalContract::STATUS_ACTIVE)
                    @can('processReturn', $contract)
                        <div class="p-4 rounded border border-primary/30 bg-primary/5 mb-6">
                            <h6 class="font-semibold mb-1">Process Vehicle Return &amp; Inspection</h6>
                            <p class="text-xs text-textmuted mb-4">
                                Late fees are computed automatically at <strong>PHP {{ number_format((float) ($contract->vehicle->category?->late_fee_per_hour ?? 0), 2) }}/hour</strong> past {{ $contract->expected_return_date?->format('M d, Y H:i') }}.
                                Reporting <strong>Major Damage</strong> places the vehicle under <strong>Maintenance</strong>; otherwise it returns to <strong>Available</strong>.
                            </p>

                            <form method="POST" action="{{ route('rentals.return', $contract) }}" class="grid grid-cols-12 gap-4">
                                @csrf
                                <div class="md:col-span-4 col-span-12">
                                    <label for="actual_return_date" class="form-label text-xs">Actual Return Date &amp; Time</label>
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
                                    <label for="return_odometer_km" class="form-label text-xs">Return Odometer (km &ge; {{ number_format((int) $contract->pickup_odometer_km) }})</label>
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
                                    <label for="fuel_level" class="form-label text-xs">Fuel Level</label>
                                    <select name="fuel_level" id="fuel_level" class="form-control" required>
                                        @foreach (\App\Models\ReturnInspection::fuelLevels() as $fuel)
                                            <option value="{{ $fuel }}" @selected(old('fuel_level', \App\Models\ReturnInspection::FUEL_FULL) === $fuel)>
                                                {{ ucwords(str_replace('_', ' ', $fuel)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="md:col-span-4 col-span-12">
                                    <label for="condition_status" class="form-label text-xs">Condition Status</label>
                                    <select name="condition_status" id="condition_status" class="form-control" required>
                                        @foreach (\App\Models\ReturnInspection::conditionStatuses() as $condition)
                                            <option value="{{ $condition }}" @selected(old('condition_status', \App\Models\ReturnInspection::CONDITION_GOOD) === $condition)>
                                                {{ ucwords(str_replace('_', ' ', $condition)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="md:col-span-4 col-span-12">
                                    <label for="damage_fee" class="form-label text-xs">Damage Fee (PHP)</label>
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
                                    <label for="damage_notes" class="form-label text-xs">Inspection / Damage Notes</label>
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
                    @endcan
                @endif

                @if ($contract->returnInspection)
                    @php
                        $inspection = $contract->returnInspection;
                        $conditionBadge = match ($inspection->condition_status) {
                            'good' => 'bg-success/10 text-success',
                            'minor_damage' => 'bg-warning/10 text-warning',
                            default => 'bg-danger/10 text-danger',
                        };
                    @endphp
                    <div class="p-4 rounded border border-defaultborder mb-6">
                        <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
                            <h6 class="font-semibold mb-0">Return Inspection Report</h6>
                            <span class="badge {{ $conditionBadge }} uppercase">{{ str_replace('_', ' ', $inspection->condition_status) }}</span>
                        </div>
                        <div class="grid grid-cols-12 gap-4 text-sm">
                            <div class="md:col-span-3 col-span-6">
                                <div class="text-xs text-textmuted">Inspected By</div>
                                <div class="font-semibold">{{ $inspection->inspectedBy?->name ?? 'System' }}</div>
                                <div class="text-xs text-textmuted">{{ $inspection->inspected_at?->format('M d, Y H:i') }}</div>
                            </div>
                            <div class="md:col-span-3 col-span-6">
                                <div class="text-xs text-textmuted">Odometer / Fuel</div>
                                <div class="font-semibold">{{ number_format((int) $inspection->return_odometer_km) }} km</div>
                                <div class="text-xs text-textmuted">Fuel: {{ ucwords(str_replace('_', ' ', $inspection->fuel_level)) }}</div>
                            </div>
                            <div class="md:col-span-3 col-span-6">
                                <div class="text-xs text-textmuted">Late Penalty ({{ $inspection->late_hours }} hr)</div>
                                <div class="font-semibold text-warning">PHP {{ number_format((float) $inspection->late_fee, 2) }}</div>
                            </div>
                            <div class="md:col-span-3 col-span-6">
                                <div class="text-xs text-textmuted">Damage Fee</div>
                                <div class="font-semibold text-danger">PHP {{ number_format((float) $inspection->damage_fee, 2) }}</div>
                            </div>
                            @if ($inspection->damage_notes)
                                <div class="col-span-12 text-xs text-textmuted border-t border-defaultborder pt-2">
                                    <strong>Notes:</strong> {{ $inspection->damage_notes }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($contract->status !== \App\Models\RentalContract::STATUS_CANCELLED && $contract->status !== \App\Models\RentalContract::STATUS_COMPLETED && $remainingBalance > 0.009)
                    @can('recordPayment', $contract)
                        <div class="p-4 rounded border border-success/30 bg-success/5 mb-6">
                            <h6 class="font-semibold mb-1">Record Payment</h6>
                            <p class="text-xs text-textmuted mb-4">
                                Remaining balance due: <strong>PHP {{ number_format($remainingBalance, 2) }}</strong>. Returned contracts automatically transition to <strong>Completed</strong> once the balance reaches zero.
                            </p>

                            <form method="POST" action="{{ route('rentals.payments.store', $contract) }}" class="grid grid-cols-12 gap-4" id="payment-form">
                                @csrf
                                <div class="md:col-span-4 col-span-12">
                                    <label for="payment_method" class="form-label text-xs">Payment Method</label>
                                    <select name="payment_method" id="payment_method" class="form-control" required>
                                        @foreach ($paymentMethods as $code => $label)
                                            <option value="{{ $code }}" @selected($selectedMethod === $code)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="md:col-span-4 col-span-12">
                                    <label for="amount" class="form-label text-xs">Payment Amount (PHP)</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        max="{{ number_format($remainingBalance, 2, '.', '') }}"
                                        name="amount"
                                        id="amount"
                                        value="{{ old('amount', number_format($remainingBalance, 2, '.', '')) }}"
                                        class="form-control"
                                        required
                                    >
                                </div>

                                <div class="md:col-span-4 col-span-12 payment-fields" data-method="cash">
                                    <label for="cash_tendered" class="form-label text-xs">Cash Tendered (PHP)</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="cash_tendered"
                                        id="cash_tendered"
                                        value="{{ old('cash_tendered', number_format($remainingBalance, 2, '.', '')) }}"
                                        class="form-control"
                                    >
                                </div>

                                <div class="md:col-span-4 col-span-12 payment-fields hidden" data-method="bank_transfer">
                                    <label for="bank_name" class="form-label text-xs">Bank Name</label>
                                    <input
                                        type="text"
                                        name="bank_name"
                                        id="bank_name"
                                        value="{{ old('bank_name') }}"
                                        class="form-control"
                                        placeholder="e.g. BDO, BPI, UnionBank"
                                    >
                                </div>

                                <div class="md:col-span-4 col-span-12 payment-fields hidden" data-method="bank_transfer">
                                    <label for="transfer_reference" class="form-label text-xs">Transfer Reference No.</label>
                                    <input
                                        type="text"
                                        name="transfer_reference"
                                        id="transfer_reference"
                                        value="{{ old('transfer_reference') }}"
                                        class="form-control"
                                        placeholder="Min. 5 characters"
                                    >
                                </div>

                                <div class="md:col-span-4 col-span-12 payment-fields hidden" data-method="card">
                                    <label for="card_last_four" class="form-label text-xs">Card Last 4 Digits</label>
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

                                <div class="md:col-span-4 col-span-12 payment-fields hidden" data-method="card">
                                    <label for="approval_code" class="form-label text-xs">Terminal Approval Code</label>
                                    <input
                                        type="text"
                                        name="approval_code"
                                        id="approval_code"
                                        value="{{ old('approval_code') }}"
                                        class="form-control"
                                        placeholder="e.g. APPR8812"
                                    >
                                </div>

                                <div class="col-span-12">
                                    <button type="submit" class="ti-btn ti-btn-success-full !text-white">
                                        <i class="ri-secure-payment-line me-1"></i> Record Payment
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endcan
                @endif

                <div class="mt-4">
                    <h6 class="font-semibold mb-3">Payment Ledger</h6>
                    <div class="table-responsive">
                        <table class="table ti-custom-table table-bordered w-full text-nowrap">
                            <thead class="bg-light">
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
                                        <td>{{ $payment->paid_at?->format('M d, Y H:i') }}</td>
                                        <td class="uppercase">{{ str_replace('_', ' ', $payment->payment_method) }}</td>
                                        <td class="font-semibold">{{ $payment->reference_number ?? '—' }}</td>
                                        <td class="font-semibold">PHP {{ number_format((float) $payment->amount, 2) }}</td>
                                        <td>{{ $payment->recordedBy?->name ?? 'System' }}</td>
                                        <td>
                                            <span class="badge {{ $payment->isPaid() ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }} uppercase">
                                                {{ $payment->status }}
                                            </span>
                                        </td>
                                        @if (auth()->user()?->isAdmin())
                                            <td>
                                                @if ($payment->isPaid())
                                                    <form method="POST" action="{{ route('payments.refund', $payment) }}" class="flex items-center gap-2">
                                                        @csrf
                                                        <input type="text" name="refund_reason" class="form-control form-control-sm !w-44" placeholder="Refund reason" required>
                                                        <button type="submit" class="ti-btn ti-btn-sm ti-btn-danger" onclick="return confirm('Refund payment {{ $payment->reference_number }}?');">
                                                            Refund
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-xs text-textmuted">Refunded</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()?->isAdmin() ? 7 : 6 }}" class="text-center py-4 text-textmuted">
                                            No payments recorded for this contract yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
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
