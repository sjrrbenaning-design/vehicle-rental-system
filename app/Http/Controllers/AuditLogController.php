<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        $search = trim((string) $request->query('search', ''));
        $entityType = (string) $request->query('entity_type', '');
        $action = (string) $request->query('action', '');
        $userId = (string) $request->query('user_id', '');

        $logs = AuditLog::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('action', 'like', "%{$search}%")
                        ->orWhere('entity_type', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($entityType !== '', fn ($query) => $query->where('entity_type', $entityType))
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($userId !== '', fn ($query) => $query->where('user_id', (int) $userId))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $entityTypes = AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type');
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');
        $users = User::query()->orderBy('name')->get(['id', 'name']);

        return view('audit-logs.index', compact('logs', 'entityTypes', 'actions', 'users', 'search', 'entityType', 'action', 'userId'));
    }
}
