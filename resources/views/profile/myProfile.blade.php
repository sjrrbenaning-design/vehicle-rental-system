@extends('layouts.master')

@section('title', 'VRMS | My Profile')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title">My Profile</div>
                    <p class="text-xs text-textmuted mb-0">Account details and role permissions for the signed-in user.</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('profile.edit') }}" class="ti-btn ti-btn-primary-full !text-white ti-btn-sm">
                        <i class="ri-edit-line me-1"></i> Edit Profile &amp; Password
                    </a>
                    <a href="{{ route('dashboard') }}" class="ti-btn ti-btn-light ti-btn-sm">Back to Dashboard</a>
                </div>
            </div>
            <div class="box-body">
                @include('partials.alerts')

                <div class="grid grid-cols-12 gap-4">
                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Full Name</div>
                        <div class="text-base font-semibold">{{ $user->name }}</div>
                    </div>
                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Email Address</div>
                        <div class="text-base font-semibold">{{ $user->email }}</div>
                    </div>
                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Staff / ID Number</div>
                        <div class="text-base font-semibold">{{ $user->student_no ?? '—' }}</div>
                    </div>
                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Assigned Role</div>
                        <div class="mt-1">
                            <span class="badge {{ $user->isAdmin() ? 'bg-primary/10 text-primary' : 'bg-info/10 text-info' }} uppercase">
                                {{ $user->role }}
                            </span>
                        </div>
                    </div>
                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Account Status</div>
                        <div class="mt-1">
                            <span class="badge {{ $user->isActive() ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }} uppercase">
                                {{ $user->status }}
                            </span>
                        </div>
                    </div>
                    <div class="md:col-span-4 col-span-12 p-4 rounded border border-defaultborder">
                        <div class="text-xs text-textmuted uppercase mb-1">Member Since</div>
                        <div class="text-base font-semibold">{{ $user->created_at?->format('M d, Y') ?? '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
