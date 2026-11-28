@extends('layouts.master')

@section('title', 'VRMS | Vehicle Details')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div>
                    <div class="box-title">{{ $vehicle->display_name }}</div>
                    <p class="text-xs text-textmuted mb-0">Category: {{ $vehicle->category?->name }} &middot; Status: {{ strtoupper($vehicle->status) }}</p>
                </div>
                <div class="flex gap-2">
                    @can('update', $vehicle)
                        <a href="{{ route('vehicles.edit', $vehicle) }}" class="ti-btn ti-btn-primary ti-btn-sm">Edit</a>
                    @endcan
                    <a href="{{ route('vehicles.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back</a>
                </div>
            </div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Daily Rate</div>
                        <div class="text-lg font-semibold">PHP {{ number_format((float) $vehicle->daily_rate, 2) }}</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Odometer Reading</div>
                        <div class="text-lg font-semibold">{{ number_format((int) $vehicle->odometer_km) }} km</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Late Fee / Hour</div>
                        <div class="text-lg font-semibold">PHP {{ number_format((float) ($vehicle->category?->late_fee_per_hour ?? 0), 2) }}</div>
                    </div>
                    <div class="md:col-span-3 col-span-6 p-3 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted">Current Status</div>
                        <div class="text-lg font-semibold uppercase">{{ $vehicle->status }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
