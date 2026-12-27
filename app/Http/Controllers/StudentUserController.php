<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentUserController extends Controller
{
    public function index()
    {
        return User::with('role')->whereRelation('role', 'name', 'student')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        $student = User::create([...$data, 'role_id' => Role::idFor('student')]);

        return response()->json($student, 201);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->hasRole('student'), 403, 'User is not a student');

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
        ]);

        // An empty password means "keep the old one".
        $user->update(array_filter($data));

        return response()->json($user);
    }

    public function destroy(User $user)
    {
        abort_unless($user->hasRole('student'), 403, 'User is not a student');

        $user->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }
}
