@extends('layouts.master')

@section('title', 'VRMS | Edit Vehicle Category')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Edit Category: {{ $category->name }}</div>
                <a href="{{ route('vehicle-categories.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back</a>
            </div>
            <div class="box-body">
                @include('partials.alerts')

                <form method="POST" action="{{ route('vehicle-categories.update', $category) }}" class="grid grid-cols-12 gap-4">
                    @csrf
                    @method('PUT')
                    <div class="md:col-span-6 col-span-12">
                        <label for="name" class="form-label">Category Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $category->name) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-3 col-span-12">
                        <label for="default_daily_rate" class="form-label">Default Daily Rate (PHP)</label>
                        <input type="number" step="0.01" min="1" name="default_daily_rate" id="default_daily_rate" value="{{ old('default_daily_rate', $category->default_daily_rate) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-3 col-span-12">
                        <label for="late_fee_per_hour" class="form-label">Late Fee / Hour (PHP)</label>
                        <input type="number" step="0.01" min="0" name="late_fee_per_hour" id="late_fee_per_hour" value="{{ old('late_fee_per_hour', $category->late_fee_per_hour) }}" class="form-control" required>
                    </div>
                    <div class="col-span-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea name="description" id="description" rows="3" class="form-control">{{ old('description', $category->description) }}</textarea>
                    </div>
                    <div class="col-span-12 flex gap-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white">Update Category</button>
                        <a href="{{ route('vehicle-categories.index') }}" class="ti-btn ti-btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
