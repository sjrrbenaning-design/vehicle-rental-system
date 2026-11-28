@extends('layouts.master')

@section('title', 'VRMS | Add Customer')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Register New Customer</div>
                <a href="{{ route('customers.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back</a>
            </div>
            <div class="box-body">
                @include('partials.alerts')

                <form method="POST" action="{{ route('customers.store') }}" class="grid grid-cols-12 gap-4">
                    @csrf
                    <div class="md:col-span-6 col-span-12">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" name="full_name" id="full_name" value="{{ old('full_name') }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="form-control" placeholder="e.g. 09171234567" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="license_number" class="form-label">Driver's License Number</label>
                        <input type="text" name="license_number" id="license_number" value="{{ old('license_number') }}" class="form-control" placeholder="e.g. N01-22-123456" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="license_expiry" class="form-label">License Expiry Date</label>
                        <input type="date" name="license_expiry" id="license_expiry" value="{{ old('license_expiry') }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="customer_type" class="form-label">Customer Type</label>
                        <select name="customer_type" id="customer_type" class="form-control" required>
                            @foreach (\App\Models\Customer::types() as $type)
                                <option value="{{ $type }}" @selected(old('customer_type', 'regular') === $type)>
                                    {{ ucfirst($type) }} {{ $type === 'corporate' ? '(15% Corporate Rate Eligible)' : '(Standard / Weekly Rate)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-6 col-span-12 flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_blacklisted" value="1" class="form-check-input" @checked(old('is_blacklisted'))>
                            <span class="text-sm font-medium text-danger">Mark as Blacklisted (Blocks new rentals)</span>
                        </label>
                    </div>
                    <div class="col-span-12 flex gap-2 mt-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white">Save Customer</button>
                        <a href="{{ route('customers.index') }}" class="ti-btn ti-btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
