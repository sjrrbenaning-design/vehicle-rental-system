@extends('layouts.master')

@section('title', 'VRMS | Edit User')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex justify-between items-center">
                <div class="box-title">Edit User: {{ $user->name }}</div>
                <a href="{{ route('user.index') }}" class="ti-btn ti-btn-light ti-btn-sm">Back to List</a>
            </div>
            <div class="box-body">
                @include('partials.alerts')

                <form method="POST" action="{{ route('user.update', $user->id) }}" class="grid grid-cols-12 gap-4">
                    @csrf
                    @method('PUT')
                    <div class="md:col-span-6 col-span-12">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="student_no" class="form-label">Staff / ID Number</label>
                        <input type="text" name="student_no" id="student_no" value="{{ old('student_no', $user->student_no) }}" class="form-control">
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="role" class="form-label">Role</label>
                        <select name="role" id="role" class="form-control" required>
                            <option value="staff" @selected(old('role', $user->role) === 'staff')>Staff (Rental Agent)</option>
                            <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin (Manager)</option>
                        </select>
                    </div>
                    <div class="md:col-span-4 col-span-12">
                        <label for="status" class="form-label">Account Status</label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="active" @selected(old('status', $user->status) === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $user->status) === 'inactive')>Inactive</option>
                        </select>
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="password" class="form-label">New Password (leave blank to keep current)</label>
                        <input type="password" name="password" id="password" class="form-control">
                    </div>
                    <div class="md:col-span-6 col-span-12">
                        <label for="password_confirmation" class="form-label">Confirm New Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control">
                    </div>
                    <div class="col-span-12 flex gap-2 mt-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white">Save Changes</button>
                        <a href="{{ route('user.index') }}" class="ti-btn ti-btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
