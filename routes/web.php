<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentSubmissionController;
use App\Models\Assignment;
use App\Models\Material;
use App\Models\Submission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// The login page, or the dashboard for a signed-in user
Route::redirect('/', '/dashboard');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/courses', [DashboardController::class, 'courses'])->name('courses');
        Route::get('/students', [DashboardController::class, 'students'])->name('students');
        Route::get('/teachers', [DashboardController::class, 'teachers'])->name('teachers');
        Route::get('/enrollments', [DashboardController::class, 'enrollments'])->name('enrollments');
    });

    // Student
    Route::get('/student/course/{id}', fn ($id) => Inertia::render('Studentcourse', ['course_id' => $id]))
        ->whereNumber('id')->name('content_course');
    Route::post('/assignments/{assignment}/submissions', [StudentSubmissionController::class, 'store'])
        ->middleware('role:student')->name('submissions.store');

    // Assignments and files. The controllers check who can open them.
    Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::get('/assignments/{assignment}/download', [AssignmentController::class, 'download'])->name('assignments.download');
    Route::get('/materials/{material}/download', [MaterialController::class, 'download'])->name('materials.download');
    Route::get('/submissions/{submission}/download', [StudentSubmissionController::class, 'download'])->name('submissions.download');

    // Teacher
    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        $material = function (string $page) {
            return function (Material $material) use ($page) {
                Gate::authorize('manage-course', $material->course);

                return Inertia::render($page, ['material' => $material]);
            };
        };
        $assignment = function (string $page) {
            return function (Assignment $assignment) use ($page) {
                Gate::authorize('manage-course', $assignment->course);

                return Inertia::render($page, ['assignment' => $assignment]);
            };
        };

        Route::inertia('/materials/upload', 'Teacher/UploadMaterial')->name('materials.upload');
        Route::get('/materials/{material}', $material('Teacher/showMaterial'))->name('materials.show');
        Route::get('/materials/{material}/edit', $material('Teacher/editMaterial'))->name('materials.edit');

        Route::inertia('/assignments', 'Teacher/AssignmentIndex')->name('assignments.index');
        Route::inertia('/assignments/create', 'Teacher/CreateAssignment')->name('assignments.create');
        Route::get('/assignments/{assignment}/edit', $assignment('Teacher/EditAssignment'))->name('assignments.edit');
        Route::get('/assignments/{assignment}/delete', $assignment('Teacher/DeleteAssignment'))->name('assignments.delete');

        Route::get('/submissions/{submission}/grade', function (Submission $submission) {
            Gate::authorize('manage-course', $submission->assignment->course);

            return Inertia::render('Teacher/GradeSubmission', ['submission' => $submission->load('student')]);
        })->name('submissions.grade');
    });
});

require __DIR__.'/auth.php';
