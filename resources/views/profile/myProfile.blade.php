@extends('layouts.master')

@section('title', 'VRMS | My Profile')

@section('contents')
@php
    $profileUser = $user ?? auth()->user();
    $initials = collect(explode(' ', trim($profileUser->name ?? 'U')))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="md:flex block items-center justify-between mb-6 mt-[2rem] page-header-breadcrumb">
    <div class="my-auto">
        <h5 class="page-title text-[1.3125rem] font-semibold text-defaulttextcolor mb-0">My Profile</h5>
        <p class="text-[0.8125rem] text-textmuted mb-0">Account identity, role assignment, and status details</p>
    </div>
    <div class="flex flex-wrap gap-2 mt-3 md:mt-0">
        <a href="{{ route('profile.edit') }}" class="ti-btn ti-btn-primary-full !text-white">
            <i class="ri-settings-3-line me-1"></i> Edit Account Settings
        </a>
        <a href="{{ route('dashboard') }}" class="ti-btn ti-btn-outline-secondary">
            <i class="ri-arrow-left-line me-1"></i> Back to Dashboard
        </a>
    </div>
</div>

@include('partials.alerts')

<div class="grid grid-cols-12 gap-x-6">
    <div class="xl:col-span-4 col-span-12">
        <div class="box">
            <div class="box-body text-center py-6">
                @if (!empty($profileUser->photo))
                    <img src="{{ asset('storage/' . $profileUser->photo) }}"
                         alt="{{ $profileUser->name }}"
                         class="w-24 h-24 rounded-full object-cover mx-auto mb-3 border-2 border-primary/20">
                @else
                    <div class="w-24 h-24 rounded-full bg-primary/10 text-primary font-bold text-2xl flex items-center justify-center mx-auto mb-3">
                        {{ $initials }}
                    </div>
                @endif

                <h5 class="font-semibold text-defaulttextcolor mb-1">{{ $profileUser->name }}</h5>
                <p class="text-sm text-textmuted mb-3">{{ $profileUser->email }}</p>

                <div class="flex items-center justify-center gap-2">
                    <span class="badge bg-primary/10 text-primary uppercase">{{ $profileUser->role }}</span>
                    <span class="badge {{ $profileUser->isActive() ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }} uppercase">
                        {{ $profileUser->status }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="xl:col-span-8 col-span-12">
        <div class="box">
            <div class="box-header">
                <div class="box-title">Account Information</div>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full">
                        <tbody>
                            <tr>
                                <th class="w-48 bg-light">Full Name</th>
                                <td>{{ $profileUser->name }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Email Address</th>
                                <td>{{ $profileUser->email }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Employee / Staff ID</th>
                                <td>{{ $profileUser->student_no ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">System Role</th>
                                <td class="uppercase font-medium">{{ $profileUser->role }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Account Status</th>
                                <td class="uppercase font-medium">{{ $profileUser->status }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Member Since</th>
                                <td>{{ $profileUser->created_at?->format('F d, Y') ?? '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
