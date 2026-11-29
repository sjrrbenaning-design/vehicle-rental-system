@extends('layouts.master')

@section('title', 'VRMS | Customer Details')

@section('contents')
@php
    $ineligibilityReason = $customer->getIneligibilityReason();
    $isEligible = $ineligibilityReason === null;
@endphp
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title">{{ $customer->full_name }}</div>
                    <p class="text-xs text-textmuted mb-0">
                        Type: {{ strtoupper($customer->customer_type) }} &middot; License: {{ $customer->license_number }}
                    </p>
                </div>
                <div class="flex gap-2">
                    @if ($isEligible)
                        <a href="{{ route('rentals.create', ['customer_id' => $customer->id]) }}" class="ti-btn ti-btn-primary-full !text-white ti-btn-sm">
                            <i class="ri-file-add-line me-1"></i> Create Rental
                        </a>
                    @endif
                    @can('update', $customer)
                        <a href="{{ route('customers.edit', $customer) }}" class="ti-btn ti-btn-primary ti-btn-sm">Edit</a>
                    @endcan
                    <a href="{{ route('customers.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back</a>
                </div>
            </div>
            <div class="box-body">
                @if (! $isEligible)
                    <div class="alert alert-danger mb-4 rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-danger">
                        <strong>Ineligible to Rent:</strong> {{ $ineligibilityReason }}
                    </div>
                @endif

                <div class="grid grid-cols-12 gap-4 mb-6">
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Email</div>
                        <div class="text-sm font-semibold">{{ $customer->email }}</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Phone</div>
                        <div class="text-sm font-semibold">{{ $customer->phone }}</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">License Expiry</div>
                        <div class="text-sm font-semibold {{ $customer->hasValidLicense() ? '' : 'text-danger' }}">
                            {{ $customer->license_expiry?->format('M d, Y') }}
                        </div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Rental Standing</div>
                        <div class="text-sm font-semibold uppercase {{ $isEligible ? 'text-success' : 'text-danger' }}">
                            {{ $customer->is_blacklisted ? 'Blacklisted' : ($isEligible ? 'Eligible' : 'Restricted') }}
                        </div>
                    </div>
                </div>

                <h6 class="font-semibold mb-3">Recent Rental Contracts</h6>
                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>Contract Code</th>
                                <th>Vehicle</th>
                                <th>Start Date</th>
                                <th>Expected Return</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($customer->rentalContracts as $contract)
                                <tr>
                                    <td class="font-semibold">
                                        <a href="{{ route('rentals.show', $contract) }}" class="text-primary hover:underline">
                                            {{ $contract->contract_code }}
                                        </a>
                                    </td>
                                    <td>{{ $contract->vehicle?->display_name ?? '—' }}</td>
                                    <td>{{ $contract->start_date?->format('M d, Y H:i') }}</td>
                                    <td>{{ $contract->expected_return_date?->format('M d, Y H:i') }}</td>
                                    <td>PHP {{ number_format((float) $contract->total_amount, 2) }}</td>
                                    <td class="uppercase font-semibold">{{ $contract->status }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-textmuted">No rental history for this customer yet.</td>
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
