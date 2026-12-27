<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseViewController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\StudentAssignmentsController;
use App\Http\Controllers\StudentSubmissionController;
use App\Http\Controllers\StudentUserController;
use App\Http\Controllers\TeacherUserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public: get a token. Six tries a minute.
Route::post('/login', [AuthenticatedSessionController::class, 'apiLogin'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthenticatedSessionController::class, 'apiLogout']);

    // Admin: users, courses and enrollments
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('students', StudentUserController::class)->except('show')->parameters(['students' => 'user']);
        Route::apiResource('teachers', TeacherUserController::class)->except('show')->parameters(['teachers' => 'user']);
        Route::apiResource('enrollments', EnrollmentController::class)->except('show');
        Route::apiResource('courses', CourseController::class);
    });

    // Teacher: their own courses
    Route::get('/teacher/courses', [CourseController::class, 'teacherCourses'])->middleware('role:teacher');

    // Student: their own courses and submissions
    Route::middleware('role:student')->group(function () {
        Route::get('/student/courses', [CourseViewController::class, 'studentCoursesWithAssignments']);
        Route::get('/student/course/{course}/assignments', [StudentAssignmentsController::class, 'courseAssignments']);
        Route::post('/student/assignments/{assignment}/submit', [StudentSubmissionController::class, 'store']);
        Route::get('/student/assignments/{assignment}/submission', [StudentSubmissionController::class, 'show']);
    });

    // Everyone in the course. The controllers check who can open it.
    Route::get('/student/{course}/course-content', [CourseViewController::class, 'getCourseContent']);
    Route::apiResource('assignments', AssignmentController::class)->only('index', 'show')->names('api.assignments');
    Route::get('/materials/{material}', [MaterialController::class, 'show']);

    // Teacher and admin: materials, assignments and grades
    Route::middleware('role:teacher,admin')->group(function () {
        Route::put('/submissions/{submission}', [StudentSubmissionController::class, 'grade']);
        Route::apiResource('materials', MaterialController::class)->except('show');
        Route::apiResource('assignments', AssignmentController::class)->except('index', 'show')->names('api.assignments');
    });
});
