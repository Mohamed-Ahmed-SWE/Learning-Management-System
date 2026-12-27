<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Support\Facades\Gate;

class StudentAssignmentsController extends Controller
{
    public function courseAssignments(Course $course)
    {
        Gate::authorize('view-course', $course);

        return response()->json($course->assignments);
    }
}
