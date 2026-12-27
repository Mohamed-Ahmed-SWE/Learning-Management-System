<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AssignmentController extends Controller
{
    /** Students see their courses' assignments, teachers their own, and admins all of them. */
    public function index(Request $request)
    {
        $user = $request->user();

        $assignments = Assignment::with(['course', 'submissions' => fn ($q) => $q->where('student_id', $user->id)])
            ->when($user->hasRole('student'), fn ($q) => $q->whereRelation('course.enrollments', 'student_id', $user->id))
            ->when($user->hasRole('teacher'), fn ($q) => $q->whereRelation('course', 'teacher_id', $user->id))
            ->latest()
            ->latest('id')
            ->paginate(10);

        if ($request->is('api/*')) {
            return response()->json($assignments);
        }

        return Inertia::render('Assignments/Index', ['assignments' => $assignments]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'due_date' => 'required|date|after:today',
            'pdf_file' => 'required|file|mimes:pdf|max:10240', // 10 MB
        ]);

        Gate::authorize('manage-course', Course::findOrFail($data['course_id']));

        $assignment = Assignment::create([
            ...collect($data)->except('pdf_file'),
            'pdf_path' => $request->file('pdf_file')->store('assignments'),
        ]);

        return response()->json([
            'message' => 'Assignment created successfully',
            'assignment' => $assignment->load('course'),
        ], 201);
    }

    public function show(Request $request, Assignment $assignment)
    {
        Gate::authorize('view-course', $assignment->course);

        $assignment->load(['submissions' => fn ($q) => $q->where('student_id', $request->user()->id)]);

        if ($request->is('api/*')) {
            return response()->json($assignment);
        }

        return Inertia::render('Assignments/Show', ['assignment' => $assignment]);
    }

    public function update(Request $request, Assignment $assignment)
    {
        Gate::authorize('manage-course', $assignment->course);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'due_date' => 'required|date',
            'pdf_file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $oldFile = $assignment->pdf_path;
        $newFile = $request->file('pdf_file')?->store('assignments');

        $assignment->update([
            ...collect($data)->except('pdf_file'),
            'pdf_path' => $newFile ?? $oldFile,
        ]);

        if ($newFile && $oldFile) {
            Storage::delete($oldFile);
        }

        return response()->json([
            'message' => 'Assignment updated successfully',
            'assignment' => $assignment->fresh(['course']),
        ]);
    }

    public function destroy(Assignment $assignment)
    {
        Gate::authorize('manage-course', $assignment->course);

        $files = $assignment->submissions()->pluck('pdf_path')->push($assignment->pdf_path)->filter()->all();
        $assignment->delete();
        Storage::delete($files);

        return response()->json(['message' => 'Assignment deleted successfully']);
    }

    public function download(Assignment $assignment)
    {
        Gate::authorize('view-course', $assignment->course);

        return $this->sendFile($assignment->pdf_path, $assignment->title);
    }
}
