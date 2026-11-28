<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::all();
        return view('user.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('user.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:500',
            'email'      => 'required|string|email|max:50|unique:users',
            'student_no' => 'nullable|string|max:50|unique:users',
            'password'   => 'required|string|min:8',
        ]);

        User::create([
            'name'       => $request->name,
            'email'      => $request->email,
            'student_no' =>     $request->student_no,
            'password'   => bcrypt($request->password),
        ]);

        return redirect()->route('user.index')->with('success', 'User created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = User::findOrFail($id);
        return view('user.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, string $id)
{
    
    $user = User::findOrFail($id);

    $validated = $request->validate([
        'status' => 'required|in:active,inactive',
    ]);

    $user->status = $validated['status'];
    $user->save();

    return redirect()->route('user.index')->with('success', 'User status updated successfully.');
}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return redirect()->route('user.index')->with('success', 'User deleted successfully.');
    }
}
