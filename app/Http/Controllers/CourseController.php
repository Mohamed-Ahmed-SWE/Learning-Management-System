<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index()
    {
        return Course::with('teacher')->get();
    }

    public function store(Request $request)
    {
        $course = Course::create($request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'teacher_id' => ['required', $this->isTeacher()],
            'is_public' => 'sometimes|boolean',
        ]));

        return response()->json($course, 201);
    }

    public function show(Course $course)
    {
        return $course->load('teacher', 'students', 'enrollments', 'materials', 'assignments');
    }

    public function update(Request $request, Course $course)
    {
        $course->update($request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'teacher_id' => ['sometimes', 'required', $this->isTeacher()],
            'is_public' => 'sometimes|boolean',
        ]));

        return response()->json($course);
    }

    public function destroy(Course $course)
    {
        $course->delete();

        return response()->json(['message' => 'Course deleted successfully']);
    }

    /** The signed-in teacher's courses, with their assignments and who submitted them. */
    public function teacherCourses(Request $request)
    {
        return $request->user()->courses()->with('assignments.submissions.student')->get();
    }

    private function isTeacher()
    {
        return Rule::exists('users', 'id')->where('role_id', Role::idFor('teacher'));
    }
}
