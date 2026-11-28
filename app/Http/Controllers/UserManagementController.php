<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('student_no', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('user.index', compact('users', 'search', 'role', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('user.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_no' => $validated['student_no'] ?? null,
            'role' => $validated['role'],
            'status' => $validated['status'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        return redirect()->route('user.index')->with('success', 'User created successfully.');
    }

    public function edit(string $id): View
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('update', $user);

        return view('user.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, string $id): RedirectResponse
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('update', $user);

        $validated = $request->validated();

        if ($user->id === $request->user()->id && $validated['status'] === User::STATUS_INACTIVE) {
            return back()->with('error', 'You cannot deactivate your own active administrator account.');
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->student_no = $validated['student_no'] ?? null;
        $user->role = $validated['role'];

        if ($validated['status'] === User::STATUS_ACTIVE) {
            $user->activate();
        } else {
            $user->deactivate();
        }

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('user.index')->with('success', 'User account updated successfully.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('delete', $user);

        $user->delete();

        return redirect()->route('user.index')->with('success', 'User deleted successfully.');
    }
}
