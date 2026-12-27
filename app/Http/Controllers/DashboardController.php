<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return match ($request->user()->role?->name) {
            'admin' => Inertia::render('Dashboard', ['stats' => $this->stats(), 'charts' => $this->charts()]),
            'teacher' => Inertia::render('TeacherDashboard'),
            'student' => Inertia::render('StudentDashboard'),
            default => abort(403, 'Unauthorized'),
        };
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

    private function stats(): array
    {
        return [
            'teachers' => User::whereRelation('role', 'name', 'teacher')->count(),
            'students' => User::whereRelation('role', 'name', 'student')->count(),
            'courses' => Course::count(),
            'materials' => Material::count(),
        ];
    }

    /** The numbers behind the three charts, as label => count. */
    private function charts(): array
    {
        $week = collect(range(6, 0))->map(fn ($n) => today()->subDays($n));
        $submissions = Submission::where('created_at', '>=', $week->first())->pluck('created_at')
            ->countBy(fn ($date) => $date->toDateString());

        $months = collect(range(5, 0))->map(fn ($n) => today()->startOfMonth()->subMonths($n));
        $enrollments = Enrollment::where('created_at', '>=', $months->first())->pluck('created_at')
            ->countBy(fn ($date) => $date->format('Y-m'));

        // The five biggest courses, and the rest together
        $courses = Course::has('enrollments')->withCount('enrollments')->orderByDesc('enrollments_count')->get();
        $students = $courses->take(5)->map(fn ($course) => ['label' => $course->title, 'count' => $course->enrollments_count]);
        if ($courses->count() > 5) {
            $students->push(['label' => 'Other courses', 'count' => $courses->skip(5)->sum('enrollments_count')]);
        }

        return [
            'submissions' => $week->map(fn ($day) => ['label' => $day->format('D'), 'count' => $submissions[$day->toDateString()] ?? 0]),
            'students' => $students,
            'enrollments' => $months->map(fn ($month) => ['label' => $month->format('M'), 'count' => $enrollments[$month->format('Y-m')] ?? 0]),
        ];
    }
}
