<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $page = match ($request->user()->role?->name) {
            'admin' => 'Dashboard',
            'teacher' => 'TeacherDashboard',
            'student' => 'StudentDashboard',
            default => abort(403, 'Unauthorized'),
        };

        return Inertia::render($page);
    }

    public function students()
    {
        return Inertia::render('Students');
    }

    public function teachers()
    {
        return Inertia::render('Teachers');
    }

    public function enrollments()
    {
        return Inertia::render('Enrollments');
    }

    public function courses()
    {
        return Inertia::render('Courses');
    }
}
