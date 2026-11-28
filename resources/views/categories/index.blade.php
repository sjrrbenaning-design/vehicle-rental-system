@extends('layouts.master')

@section('title', 'VRMS | Vehicle Categories')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title">Vehicle Categories</div>
                    <p class="text-[0.75rem] mb-0 text-textmuted">Configure default daily rental rates and hourly late-return fees per vehicle class.</p>
                </div>
                @can('create', \App\Models\VehicleCategory::class)
                    <a href="{{ route('vehicle-categories.create') }}" class="ti-btn ti-btn-primary-full !text-white">
                        <i class="ri-add-line me-1"></i> Add Category
                    </a>
                @endcan
            </div>
            <div class="box-body">
                @include('partials.alerts')

                <form method="GET" action="{{ route('vehicle-categories.index') }}" class="grid grid-cols-12 gap-3 mb-5">
                    <div class="md:col-span-9 col-span-12">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search categories...">
                    </div>
                    <div class="md:col-span-3 col-span-12 flex gap-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white w-full">Search</button>
                        <a href="{{ route('vehicle-categories.index') }}" class="ti-btn ti-btn-light">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Default Daily Rate</th>
                                <th>Late Fee / Hour</th>
                                <th>Vehicles</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <td class="font-semibold">{{ $category->name }}</td>
                                    <td class="whitespace-normal max-w-xs">{{ $category->description ?? '—' }}</td>
                                    <td>PHP {{ number_format((float) $category->default_daily_rate, 2) }}</td>
                                    <td>PHP {{ number_format((float) $category->late_fee_per_hour, 2) }}</td>
                                    <td>
                                        <a href="{{ route('vehicles.index', ['category_id' => $category->id]) }}" class="text-primary underline">
                                            {{ $category->vehicles_count }} units
                                        </a>
                                    </td>
                                    <td>
                                        <div class="flex gap-2">
                                            @can('update', $category)
                                                <a href="{{ route('vehicle-categories.edit', $category) }}" class="ti-btn ti-btn-sm ti-btn-primary">
                                                    <i class="ri-edit-line"></i> Edit
                                                </a>
                                            @endcan
                                            @can('delete', $category)
                                                <form method="POST" action="{{ route('vehicle-categories.destroy', $category) }}" onsubmit="return confirm('Delete category {{ $category->name }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="ti-btn ti-btn-sm ti-btn-danger">
                                                        <i class="ri-delete-bin-7-line"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-textmuted">No vehicle categories found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $categories->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
