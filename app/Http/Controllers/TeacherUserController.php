<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherUserController extends Controller
{
    public function index()
    {
        return User::whereRelation('role', 'name', 'teacher')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        $teacher = User::create([...$data, 'role_id' => Role::idFor('teacher')]);

        return response()->json($teacher, 201);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->hasRole('teacher'), 403, 'User is not a teacher');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
        ]);

        // An empty password means "keep the old one".
        $user->update(array_filter($data));

        return response()->json($user);
    }

    public function destroy(User $user)
    {
        abort_unless($user->hasRole('teacher'), 403, 'User is not a teacher');

        // Deleting the teacher would also delete the courses and the students' work in them.
        if ($user->courses()->exists()) {
            return response()->json([
                'message' => 'This teacher still has courses. Give them to another teacher first.',
            ], 422);
        }

        $user->delete();

        return response()->json(null, 204);
    }
}
