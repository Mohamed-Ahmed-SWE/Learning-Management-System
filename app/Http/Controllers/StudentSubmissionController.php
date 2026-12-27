<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class StudentSubmissionController extends Controller
{
    /** Submit an assignment, once for each student. */
    public function store(Request $request, Assignment $assignment)
    {
        Gate::authorize('view-course', $assignment->course);

        $data = $request->validate([
            'content' => 'nullable|string',
            'submission_file' => 'required|file|mimes:pdf,doc,docx|max:10240', // 10 MB
        ]);

        $path = $request->file('submission_file')->store('submissions');

        try {
            $submission = DB::transaction(fn () => Submission::create([
                'assignment_id' => $assignment->id,
                'student_id' => $request->user()->id,
                'content' => $data['content'] ?? null,
                'pdf_path' => $path,
            ]));
        } catch (UniqueConstraintViolationException) {
            Storage::delete($path);
            $message = 'You have already submitted this assignment.';

            return $request->is('api/*')
                ? response()->json(['message' => $message], 400)
                : back()->withErrors(['submission_file' => $message]);
        }

        return $request->is('api/*')
            ? response()->json(['message' => 'Submission created successfully.', 'submission' => $submission], 201)
            : back();
    }

    /** The student's own grade and feedback. */
    public function show(Request $request, Assignment $assignment)
    {
        $submission = $assignment->submissions()->where('student_id', $request->user()->id)->first();

        if (! $submission) {
            return response()->json(['message' => 'Submission not found.'], 404);
        }

        return response()->json($submission->only('grade', 'feedback'));
    }

    /** The course's teacher gives a grade and feedback. */
    public function grade(Request $request, Submission $submission)
    {
        Gate::authorize('manage-course', $submission->assignment->course);

        $submission->update($request->validate([
            'grade' => 'required|string|max:20',
            'feedback' => 'nullable|string|max:2000',
        ]));

        return response()->json($submission->only('id', 'grade', 'feedback'));
    }

    /** The course's teacher opens a student's file. A student can open only their own. */
    public function download(Request $request, Submission $submission)
    {
        abort_unless(
            $submission->student_id === $request->user()->id
                || Gate::allows('manage-course', $submission->assignment->course),
            403
        );

        return $this->sendFile($submission->pdf_path, $submission->student->name.' '.$submission->assignment->title);
    }
}
