<?php

namespace App\Providers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Material;
use App\Models\Sanctum\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // Change a course's materials and assignments: its teacher, or an admin.
        Gate::define('manage-course', function (User $user, Course $course) {
            return $user->hasRole('admin')
                || ($user->hasRole('teacher') && $course->teacher_id === $user->id);
        });

        // Read them: the same people, and the students enrolled in the course.
        Gate::define('view-course', function (User $user, Course $course) {
            return Gate::forUser($user)->allows('manage-course', $course)
                || ($user->hasRole('student') && $course->enrollments()->where('student_id', $user->id)->exists());
        });
    }
}
