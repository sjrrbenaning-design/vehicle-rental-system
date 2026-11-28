@extends('layouts.master')

@section('title', 'VRMS | Add Vehicle')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Add Fleet Vehicle</div>
                <a href="{{ route('vehicles.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back</a>
            </div>
            <div class="box-body">
                @include('partials.alerts')

                <form method="POST" action="{{ route('vehicles.store') }}" class="grid grid-cols-12 gap-4">
                    @csrf
                    <div class="md:col-span-4 col-span-12">
                        <label for="category_id" class="form-label">Category</label>
                        <select name="category_id" id="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                    {{ $category->name }} (Default: PHP {{ number_format((float) $category->default_daily_rate, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="plate_number" class="form-label">Plate Number</label>
                        <input type="text" name="plate_number" id="plate_number" value="{{ old('plate_number') }}" class="form-control" placeholder="e.g. ABC-1234" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="year" class="form-label">Model Year</label>
                        <input type="number" name="year" id="year" value="{{ old('year', date('Y')) }}" class="form-control" min="1990" max="{{ date('Y') + 2 }}" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="brand" class="form-label">Brand</label>
                        <input type="text" name="brand" id="brand" value="{{ old('brand') }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="model" class="form-label">Model</label>
                        <input type="text" name="model" id="model" value="{{ old('model') }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="daily_rate" class="form-label">Daily Rate (PHP)</label>
                        <input type="number" step="0.01" min="1" name="daily_rate" id="daily_rate" value="{{ old('daily_rate') }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="odometer_km" class="form-label">Current Odometer (km)</label>
                        <input type="number" min="0" name="odometer_km" id="odometer_km" value="{{ old('odometer_km', 0) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="status" class="form-label">Initial Status</label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="available" @selected(old('status', 'available') === 'available')>Available</option>
                            <option value="maintenance" @selected(old('status') === 'maintenance')>Maintenance</option>
                            <option value="retired" @selected(old('status') === 'retired')>Retired</option>
                        </select>
                    </div>
                    <div class="col-span-12 flex gap-2 mt-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white">Save Vehicle</button>
                        <a href="{{ route('vehicles.index') }}" class="ti-btn ti-btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
