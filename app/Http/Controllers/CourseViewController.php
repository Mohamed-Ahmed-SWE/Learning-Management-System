<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseViewController extends Controller
{
    /** The signed-in student's courses, and how many assignments they submitted in each. */
    public function studentCoursesWithAssignments(Request $request)
    {
        $user = $request->user();

        $courses = Course::whereHas('enrollments', fn ($q) => $q->where('student_id', $user->id))
            ->with('teacher')
            ->withCount([
                'assignments',
                'assignments as submitted_count' => fn ($q) => $q->whereHas(
                    'submissions',
                    fn ($q) => $q->where('student_id', $user->id)
                ),
            ])
            ->get();

        return response()->json([
            'student_name' => $user->name,
            'enrolled_courses_count' => $courses->count(),
            // A course is complete when all its assignments are submitted.
            'complete_assignments_courses_count' => $courses->filter(
                fn ($course) => $course->assignments_count > 0 && $course->submitted_count === $course->assignments_count
            )->count(),
            'courses' => $courses->map(fn ($course) => [
                'id' => $course->id,
                'course_title' => $course->title,
                'description' => $course->description,
                'teacher' => $course->teacher?->name ?? 'Unknown',
                'assignments' => [
                    'count' => $course->assignments_count,
                    'submit' => $course->submitted_count,
                ],
            ]),
        ]);
    }

    public function getCourseContent(Course $course)
    {
        Gate::authorize('view-course', $course);

        return response()->json([
            'course_title' => $course->title,
            'materials' => $course->materials->map(fn ($material) => [
                'title' => $material->title,
                'pdf_path' => $material->pdf_path ? route('materials.download', $material, false) : null,
            ]),
            'assignments' => $course->assignments->map(fn ($assignment) => [
                'title' => $assignment->title,
                'due_date' => $assignment->due_date->format('Y-m-d'),
                'pdf_path' => $assignment->pdf_path ? route('assignments.download', $assignment, false) : null,
            ]),
        ]);
    }
}
