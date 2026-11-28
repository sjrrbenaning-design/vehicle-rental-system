@extends('layouts.master')

@section('title', 'VRMS | Customers')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title">Customer Directory</div>
                    <p class="text-[0.75rem] mb-0 text-textmuted">Manage regular and corporate renters, driver's license validity, and blacklist eligibility.</p>
                </div>
                @can('create', \App\Models\Customer::class)
                    <a href="{{ route('customers.create') }}" class="ti-btn ti-btn-primary-full !text-white">
                        <i class="ri-user-add-line me-1"></i> Add Customer
                    </a>
                @endcan
            </div>

            <div class="box-body">
                @include('partials.alerts')

                <form method="GET" action="{{ route('customers.index') }}" class="grid grid-cols-12 gap-3 mb-5">
                    <div class="md:col-span-4 col-span-12">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search name, email, phone, or license...">
                    </div>
                    <div class="md:col-span-3 col-span-6">
                        <select name="customer_type" class="form-control">
                            <option value="">All Customer Types</option>
                            @foreach (\App\Models\Customer::types() as $type)
                                <option value="{{ $type }}" @selected($customerType === $type)>{{ ucfirst($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-3 col-span-6">
                        <select name="blacklist" class="form-control">
                            <option value="">All Standing</option>
                            <option value="0" @selected($blacklistFilter === '0')>Clear Standing</option>
                            <option value="1" @selected($blacklistFilter === '1')>Blacklisted</option>
                        </select>
                    </div>
                    <div class="md:col-span-2 col-span-12 flex gap-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white w-full">Filter</button>
                        <a href="{{ route('customers.index') }}" class="ti-btn ti-btn-light">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>Full Name</th>
                                <th>Contact</th>
                                <th>Driver's License</th>
                                <th>Type</th>
                                <th>Eligibility</th>
                                <th>Contracts</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($customers as $customer)
                                @php
                                    $eligible = $customer->isEligibleToRent();
                                @endphp
                                <tr>
                                    <td class="font-semibold">
                                        <a href="{{ route('customers.show', $customer) }}" class="text-primary hover:underline">
                                            {{ $customer->full_name }}
                                        </a>
                                    </td>
                                    <td>
                                        <div>{{ $customer->email }}</div>
                                        <div class="text-xs text-textmuted">{{ $customer->phone }}</div>
                                    </td>
                                    <td>
                                        <div class="font-medium">{{ $customer->license_number }}</div>
                                        <div class="text-xs {{ $customer->hasValidLicense() ? 'text-textmuted' : 'text-danger font-semibold' }}">
                                            Exp: {{ $customer->license_expiry?->format('Y-m-d') }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $customer->isCorporate() ? 'bg-primary/10 text-primary' : 'bg-light text-defaulttextcolor' }} uppercase">
                                            {{ $customer->customer_type }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($customer->is_blacklisted)
                                            <span class="badge bg-danger/10 text-danger uppercase">Blacklisted</span>
                                        @elseif (! $eligible)
                                            <span class="badge bg-warning/10 text-warning uppercase">Ineligible</span>
                                        @else
                                            <span class="badge bg-success/10 text-success uppercase">Eligible</span>
                                        @endif
                                    </td>
                                    <td>{{ $customer->rental_contracts_count }}</td>
                                    <td>
                                        <div class="flex gap-2">
                                            <a href="{{ route('customers.show', $customer) }}" class="ti-btn ti-btn-sm ti-btn-light">View</a>
                                            @can('update', $customer)
                                                <a href="{{ route('customers.edit', $customer) }}" class="ti-btn ti-btn-sm ti-btn-primary">Edit</a>
                                            @endcan
                                            @can('delete', $customer)
                                                <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete customer {{ $customer->full_name }}?');">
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
                                    <td colspan="7" class="text-center py-4 text-textmuted">No customers match your search filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $customers->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
