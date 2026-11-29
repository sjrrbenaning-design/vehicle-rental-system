@extends('layouts.master')

@section('title', 'VRMS | New Rental Contract')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div>
                    <div class="box-title">Create Rental Contract</div>
                    <p class="text-xs text-textmuted mb-0">Pricing is automatically computed using the <code>RentalRatePolicy</code> hierarchy (Standard, Weekly &ge; 7 days, Corporate).</p>
                </div>
                <a href="{{ route('rentals.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back</a>
            </div>
            <div class="box-body">
                @include('partials.alerts')

                <form method="POST" action="{{ route('rentals.store') }}" class="grid grid-cols-12 gap-4" id="rental-create-form">
                    @csrf
                    <div class="md:col-span-6 col-span-12">
                        <label for="customer_id" class="form-label">Customer</label>
                        <select name="customer_id" id="customer_id" class="form-control" required>
                            <option value="">Select Customer</option>
                            @php
                                $selectedCustomerId = (string) old('customer_id', request()->query('customer_id', ''));
                            @endphp
                            @foreach ($customers as $customer)
                                @php
                                    $isEligible = $customer->isEligibleToRent();
                                @endphp
                                <option
                                    value="{{ $customer->id }}"
                                    data-type="{{ $customer->customer_type }}"
                                    data-eligible="{{ $isEligible ? '1' : '0' }}"
                                    @selected($selectedCustomerId === (string) $customer->id)
                                >
                                    {{ $customer->full_name }} ({{ strtoupper($customer->customer_type) }})
                                    {{ $isEligible ? '' : ' - INELIGIBLE' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-6 col-span-12">
                        <label for="vehicle_id" class="form-label">Vehicle</label>
                        <select name="vehicle_id" id="vehicle_id" class="form-control" required>
                            <option value="">Select Vehicle</option>
                            @foreach ($vehicles as $vehicle)
                                <option
                                    value="{{ $vehicle->id }}"
                                    data-rate="{{ (float) $vehicle->daily_rate }}"
                                    @selected((string) old('vehicle_id') === (string) $vehicle->id)
                                >
                                    {{ $vehicle->display_name }} &mdash; PHP {{ number_format((float) $vehicle->daily_rate, 2) }}/day [{{ strtoupper($vehicle->status) }}]
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-4 col-span-12">
                        <label for="start_date" class="form-label">Start Date &amp; Time</label>
                        <input
                            type="datetime-local"
                            name="start_date"
                            id="start_date"
                            value="{{ old('start_date', now()->addHour()->format('Y-m-d\TH:i')) }}"
                            class="form-control"
                            required
                        >
                    </div>

                    <div class="md:col-span-4 col-span-12">
                        <label for="expected_return_date" class="form-label">Expected Return Date &amp; Time</label>
                        <input
                            type="datetime-local"
                            name="expected_return_date"
                            id="expected_return_date"
                            value="{{ old('expected_return_date', now()->addDays(3)->addHour()->format('Y-m-d\TH:i')) }}"
                            class="form-control"
                            required
                        >
                    </div>

                    <div class="md:col-span-4 col-span-12">
                        <label for="rate_policy_type" class="form-label">Rate Policy</label>
                        <select name="rate_policy_type" id="rate_policy_type" class="form-control">
                            <option value="auto" @selected(old('rate_policy_type', 'auto') === 'auto')>Auto-Resolve (Recommended)</option>
                            <option value="standard_daily" @selected(old('rate_policy_type') === 'standard_daily')>Standard Daily Rate (0%)</option>
                            <option value="weekly_discount" @selected(old('rate_policy_type') === 'weekly_discount')>Weekly Discount Rate (10%, &ge; 7 days)</option>
                            <option value="corporate" @selected(old('rate_policy_type') === 'corporate')>Corporate Rate (15%, Corporate only)</option>
                        </select>
                    </div>

                    <div class="col-span-12">
                        <div class="p-4 rounded border border-defaultborder bg-light/50 grid grid-cols-12 gap-3" id="pricing-preview">
                            <div class="md:col-span-3 col-span-6">
                                <div class="text-xs text-textmuted">Estimated Days</div>
                                <div class="text-base font-semibold" id="preview-days">&mdash;</div>
                            </div>
                            <div class="md:col-span-3 col-span-6">
                                <div class="text-xs text-textmuted">Estimated Subtotal</div>
                                <div class="text-base font-semibold" id="preview-subtotal">&mdash;</div>
                            </div>
                            <div class="md:col-span-3 col-span-6">
                                <div class="text-xs text-textmuted">Estimated Discount</div>
                                <div class="text-base font-semibold text-success" id="preview-discount">&mdash;</div>
                            </div>
                            <div class="md:col-span-3 col-span-6">
                                <div class="text-xs text-textmuted">Estimated Total</div>
                                <div class="text-base font-bold text-primary" id="preview-total">&mdash;</div>
                            </div>
                            <div class="col-span-12 hidden text-xs text-danger font-medium" id="preview-warning"></div>
                        </div>
                    </div>

                    <div class="col-span-12 flex gap-2 mt-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white">Create Pending Contract</button>
                        <a href="{{ route('rentals.index') }}" class="ti-btn ti-btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const customerSelect = document.getElementById('customer_id');
        const vehicleSelect = document.getElementById('vehicle_id');
        const startInput = document.getElementById('start_date');
        const endInput = document.getElementById('expected_return_date');
        const policySelect = document.getElementById('rate_policy_type');

        function updatePreview() {
            const vehicleOpt = vehicleSelect.options[vehicleSelect.selectedIndex];
            const customerOpt = customerSelect.options[customerSelect.selectedIndex];
            const rate = parseFloat(vehicleOpt?.dataset?.rate || '0');
            const customerType = customerOpt?.dataset?.type || 'regular';
            const start = startInput.value ? new Date(startInput.value) : null;
            const end = endInput.value ? new Date(endInput.value) : null;

            const warningEl = document.getElementById('preview-warning');
            if (!rate || !start || !end || end <= start) {
                document.getElementById('preview-days').textContent = '—';
                document.getElementById('preview-subtotal').textContent = '—';
                document.getElementById('preview-discount').textContent = '—';
                document.getElementById('preview-total').textContent = '—';
                if (warningEl) {
                    warningEl.textContent = '';
                    warningEl.classList.add('hidden');
                }
                return;
            }

            const diffMinutes = Math.floor((end - start) / 60000);
            const days = Math.max(1, Math.ceil(diffMinutes / 1440));
            const subtotal = rate * days;

            let discountRate = 0;
            let warningMessage = '';
            const policy = policySelect.value;
            if (policy === 'auto') {
                if (customerType === 'corporate') discountRate = 0.15;
                else if (days >= 7) discountRate = 0.10;
            } else if (policy === 'corporate') {
                if (customerType === 'corporate') {
                    discountRate = 0.15;
                } else {
                    warningMessage = 'Corporate rate policy is only available for corporate customers.';
                }
            } else if (policy === 'weekly_discount') {
                if (days >= 7) {
                    discountRate = 0.10;
                } else {
                    warningMessage = 'Weekly discount policy requires at least 7 rental days.';
                }
            }

            const discount = subtotal * discountRate;
            const total = Math.max(0, subtotal - discount);

            document.getElementById('preview-days').textContent = days + ' day(s)';
            document.getElementById('preview-subtotal').textContent = 'PHP ' + subtotal.toFixed(2);
            document.getElementById('preview-discount').textContent = '-PHP ' + discount.toFixed(2);
            document.getElementById('preview-total').textContent = 'PHP ' + total.toFixed(2);

            if (warningEl) {
                warningEl.textContent = warningMessage;
                warningEl.classList.toggle('hidden', warningMessage === '');
            }
        }

        [customerSelect, vehicleSelect, startInput, endInput, policySelect].forEach(el => {
            el?.addEventListener('change', updatePreview);
        });
        updatePreview();
    })();
</script>
@endpush
@endsection
