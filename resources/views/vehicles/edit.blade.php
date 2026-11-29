@extends('layouts.master')

@section('title', 'VRMS | Edit Vehicle')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Edit Vehicle: {{ $vehicle->plate_number }}</div>
                <a href="{{ route('vehicles.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back</a>
            </div>
            <div class="box-body">
                @include('partials.alerts')

                <form method="POST" action="{{ route('vehicles.update', $vehicle) }}" class="grid grid-cols-12 gap-4">
                    @csrf
                    @method('PUT')
                    <div class="md:col-span-4 col-span-12">
                        <label for="category_id" class="form-label">Category</label>
                        <select name="category_id" id="category_id" class="form-control" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $vehicle->category_id) === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="plate_number" class="form-label">Plate Number</label>
                        <input type="text" name="plate_number" id="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="year" class="form-label">Model Year</label>
                        <input type="number" name="year" id="year" value="{{ old('year', $vehicle->year) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="brand" class="form-label">Brand</label>
                        <input type="text" name="brand" id="brand" value="{{ old('brand', $vehicle->brand) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="model" class="form-label">Model</label>
                        <input type="text" name="model" id="model" value="{{ old('model', $vehicle->model) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="daily_rate" class="form-label">Daily Rate (PHP)</label>
                        <input type="number" step="0.01" min="1" name="daily_rate" id="daily_rate" value="{{ old('daily_rate', $vehicle->daily_rate) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="odometer_km" class="form-label">Odometer (km) &mdash; must be &ge; {{ number_format($vehicle->odometer_km) }} km</label>
                        <input type="number" min="{{ $vehicle->odometer_km }}" name="odometer_km" id="odometer_km" value="{{ old('odometer_km', $vehicle->odometer_km) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="status" class="form-label">Status</label>
                        @if ($vehicle->status === \App\Models\Vehicle::STATUS_RENTED)
                            <input type="hidden" name="status" value="{{ \App\Models\Vehicle::STATUS_RENTED }}">
                            <input type="text" id="status" value="Rented (managed via rental return)" class="form-control bg-light" disabled>
                        @else
                            <select name="status" id="status" class="form-control" required>
                                @foreach ([\App\Models\Vehicle::STATUS_AVAILABLE, \App\Models\Vehicle::STATUS_MAINTENANCE, \App\Models\Vehicle::STATUS_RETIRED] as $itemStatus)
                                    <option value="{{ $itemStatus }}" @selected(old('status', $vehicle->status) === $itemStatus)>{{ ucfirst($itemStatus) }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-span-12 flex gap-2 mt-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white">Update Vehicle</button>
                        <a href="{{ route('vehicles.index') }}" class="ti-btn ti-btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
