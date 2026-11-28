@extends('layouts.master')

@section('title', 'VRMS | User Management')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title">User Management</div>
                    <p class="text-[0.75rem] mb-0 text-textmuted">Manage administrator and rental staff accounts, roles, and activation status.</p>
                </div>
                <a href="{{ route('users.create') }}" class="ti-btn ti-btn-primary-full !text-white">
                    <i class="ri-user-add-line me-1"></i> New User
                </a>
            </div>

            <div class="box-body">
                @include('partials.alerts')

                <form method="GET" action="{{ route('user.index') }}" class="grid grid-cols-12 gap-3 mb-5">
                    <div class="md:col-span-5 col-span-12">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name, email, or employee ID...">
                    </div>
                    <div class="md:col-span-3 col-span-6">
                        <select name="role" class="form-control">
                            <option value="">All Roles</option>
                            <option value="admin" @selected($role === 'admin')>Admin</option>
                            <option value="staff" @selected($role === 'staff')>Staff</option>
                        </select>
                    </div>
                    <div class="md:col-span-2 col-span-6">
                        <select name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="active" @selected($status === 'active')>Active</option>
                            <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                        </select>
                    </div>
                    <div class="md:col-span-2 col-span-12 flex gap-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white w-full">Filter</button>
                        <a href="{{ route('user.index') }}" class="ti-btn ti-btn-light">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>Full Name</th>
                                <th>ID No</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $user)
                                <tr>
                                    <td class="font-medium">{{ $user->name }}</td>
                                    <td>{{ $user->student_no ?? '—' }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        <span class="badge {{ $user->isAdmin() ? 'bg-primary/10 text-primary' : 'bg-info/10 text-info' }} uppercase">
                                            {{ $user->role }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($user->isActive())
                                            <span class="badge bg-success/10 text-success">Active</span>
                                        @else
                                            <span class="badge bg-danger/10 text-danger">Inactive</span>
                                        @endif
                                    </td>
                                    <td>{{ $user->created_at?->format('M d, Y') }}</td>
                                    <td>
                                        <div class="flex gap-2">
                                            <a href="{{ route('user.edit', $user->id) }}" class="ti-btn ti-btn-sm ti-btn-primary">
                                                <i class="ri-edit-line"></i> Edit
                                            </a>
                                            @if (auth()->id() !== $user->id)
                                                <form action="{{ route('user.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Delete user {{ $user->name }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="ti-btn ti-btn-sm ti-btn-danger">
                                                        <i class="ri-delete-bin-7-line"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-textmuted">No users found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
