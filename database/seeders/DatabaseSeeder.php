<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            CourseSeeder::class,
            EnrollmentSeeder::class,
            MaterialSeeder::class,
            AssignmentSeeder::class,
            SubmissionSeeder::class,
        ]);

        // The demo rows point to these files, so the download buttons work.
        $files = [
            'materials/intro-laravel.pdf',
            'materials/advanced-php.pdf',
            'assignments/laravel-basics.pdf',
            'assignments/php-oop.pdf',
            'submissions/student1.pdf',
        ];

        foreach ($files as $file) {
            Storage::put($file, file_get_contents(__DIR__.'/demo.pdf'));
        }
    }
}
