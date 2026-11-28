@extends('layouts.master')

@section('title', 'VRMS | Audit Trail')

@section('contents')
<div class="grid grid-cols-12 mt-6 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="box-title">Operational Audit Trail</div>
                    <p class="text-[0.75rem] mb-0 text-textmuted">Chronological log of fleet status changes, contract transitions, return inspections, and payment events.</p>
                </div>
            </div>

            <div class="box-body">
                <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-12 gap-3 mb-5">
                    <div class="md:col-span-4 col-span-12">
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search action, entity, or actor...">
                    </div>
                    <div class="md:col-span-2 col-span-6">
                        <select name="entity_type" class="form-control">
                            <option value="">All Entities</option>
                            @foreach ($entityTypes as $type)
                                <option value="{{ $type }}" @selected($entityType === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2 col-span-6">
                        <select name="action" class="form-control">
                            <option value="">All Actions</option>
                            @foreach ($actions as $act)
                                <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2 col-span-6">
                        <select name="user_id" class="form-control">
                            <option value="">All Users</option>
                            @foreach ($users as $actor)
                                <option value="{{ $actor->id }}" @selected((string) $actor->id === $userId)>{{ $actor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2 col-span-6 flex gap-2">
                        <button type="submit" class="ti-btn ti-btn-primary-full !text-white w-full">Filter</button>
                        <a href="{{ route('audit-logs.index') }}" class="ti-btn ti-btn-light">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table ti-custom-table table-bordered w-full text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Actor</th>
                                <th>Action</th>
                                <th>Entity</th>
                                <th>Old Values</th>
                                <th>New Values</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($logs as $log)
                                <tr>
                                    <td>{{ $log->created_at?->format('M d, Y H:i:s') }}</td>
                                    <td>{{ $log->user?->name ?? 'System' }}</td>
                                    <td><span class="badge bg-primary/10 text-primary">{{ $log->action }}</span></td>
                                    <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                                    <td class="text-xs whitespace-normal max-w-xs">
                                        @if ($log->old_values)
                                            <code>{{ json_encode($log->old_values, JSON_UNESCAPED_SLASHES) }}</code>
                                        @else
                                            <span class="text-textmuted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-xs whitespace-normal max-w-xs">
                                        @if ($log->new_values)
                                            <code>{{ json_encode($log->new_values, JSON_UNESCAPED_SLASHES) }}</code>
                                        @else
                                            <span class="text-textmuted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-textmuted">No audit log entries found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
