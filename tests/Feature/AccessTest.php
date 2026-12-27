<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Who can see and change what. */
class AccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teacher;
    private User $otherTeacher;
    private User $student;
    private User $outsider;
    private Course $course;
    private Material $material;
    private Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake();

        $this->admin = User::factory()->role('admin')->create();
        $this->teacher = User::factory()->role('teacher')->create();
        $this->otherTeacher = User::factory()->role('teacher')->create();
        $this->student = User::factory()->create();
        $this->outsider = User::factory()->create();

        $this->course = Course::create(['title' => 'C1', 'teacher_id' => $this->teacher->id]);
        Enrollment::create(['course_id' => $this->course->id, 'student_id' => $this->student->id]);
        Storage::put('materials/m.pdf', 'm');
        Storage::put('assignments/a.pdf', 'a');
        $this->material = Material::create(['course_id' => $this->course->id, 'title' => 'M1', 'pdf_path' => 'materials/m.pdf']);
        $this->assignment = Assignment::create([
            'course_id' => $this->course->id, 'title' => 'A1', 'description' => 'd',
            'pdf_path' => 'assignments/a.pdf', 'due_date' => now()->addWeek(),
        ]);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('work.pdf', 10, 'application/pdf');
    }

    public function test_a_new_account_is_a_student(): void
    {
        $this->post('/register', [
            'name' => 'New', 'email' => 'new@example.com', 'role_id' => 1,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertTrue(User::firstWhere('email', 'new@example.com')->hasRole('student'));
    }

    public static function adminRequests(): array
    {
        return [
            ['GET', '/api/students'], ['POST', '/api/students'], ['PUT', '/api/students/{student}'], ['DELETE', '/api/students/{student}'],
            ['GET', '/api/teachers'], ['POST', '/api/teachers'], ['PUT', '/api/teachers/{teacher}'], ['DELETE', '/api/teachers/{teacher}'],
            ['GET', '/api/enrollments'], ['POST', '/api/enrollments'],
            ['GET', '/api/courses'], ['POST', '/api/courses'], ['PUT', '/api/courses/{course}'], ['DELETE', '/api/courses/{course}'],
            ['GET', '/students'], ['GET', '/teachers'], ['GET', '/courses'], ['GET', '/enrollments'],
        ];
    }

    #[DataProvider('adminRequests')]
    public function test_only_an_admin_manages_users_courses_and_enrollments(string $method, string $url): void
    {
        $url = strtr($url, ['{student}' => $this->student->id, '{teacher}' => $this->teacher->id, '{course}' => $this->course->id]);

        $this->json($method, $url)->assertUnauthorized();
        $this->actingAs($this->student)->json($method, $url)->assertForbidden();
        $this->actingAs($this->teacher)->json($method, $url)->assertForbidden();
        $this->assertNotContains($this->actingAs($this->admin)->json($method, $url)->status(), [401, 403, 500]);
    }

    public function test_an_admin_adds_edits_and_deletes_a_student(): void
    {
        $this->actingAs($this->admin);
        $id = $this->postJson('/api/students', ['name' => 'S', 'email' => 's@example.com', 'password' => 'password123'])
            ->assertCreated()->json('id');
        $old = User::find($id)->password;

        // The edit window sends an empty password when it is not changed.
        $this->putJson("/api/students/$id", ['name' => 'S2', 'email' => 's@example.com', 'password' => ''])->assertOk();
        $this->assertSame(['S2', $old], [User::find($id)->name, User::find($id)->password]);

        $this->deleteJson("/api/students/$id")->assertOk();
        $this->assertNull(User::find($id));
    }

    public function test_the_student_pages_cannot_change_an_admin_or_a_teacher(): void
    {
        $this->actingAs($this->admin);
        $this->deleteJson("/api/students/{$this->admin->id}")->assertForbidden();
        $this->putJson("/api/students/{$this->teacher->id}", ['name' => 'X'])->assertForbidden();
    }

    public function test_a_teacher_with_courses_is_not_deleted(): void
    {
        $this->actingAs($this->admin)->deleteJson("/api/teachers/{$this->teacher->id}")->assertUnprocessable();
        $this->actingAs($this->admin)->deleteJson("/api/teachers/{$this->otherTeacher->id}")->assertNoContent();
        $this->assertNotNull($this->course->fresh());
    }

    public function test_a_course_needs_a_real_teacher(): void
    {
        $this->actingAs($this->admin);
        $this->postJson('/api/courses', ['title' => 'X', 'teacher_id' => $this->student->id])->assertUnprocessable();
        $this->postJson('/api/courses', ['title' => 'X', 'teacher_id' => $this->teacher->id, 'is_public' => true])->assertCreated();
    }

    public function test_only_the_course_teacher_or_an_admin_changes_materials(): void
    {
        $data = fn () => ['course_id' => $this->course->id, 'title' => 'New', 'file' => $this->pdf()];

        foreach ([$this->student, $this->otherTeacher] as $user) {
            $this->actingAs($user);
            $this->postJson('/api/materials', $data())->assertForbidden();
            $this->putJson("/api/materials/{$this->material->id}", ['title' => 'X'])->assertForbidden();
            $this->deleteJson("/api/materials/{$this->material->id}")->assertForbidden();
        }

        $this->actingAs($this->teacher);
        $path = $this->postJson('/api/materials', $data())->assertCreated()->json('pdf_path');
        Storage::assertExists($path);

        $this->putJson("/api/materials/{$this->material->id}", ['title' => 'X', 'file' => $this->pdf()])->assertOk();
        Storage::assertMissing('materials/m.pdf');
        $this->deleteJson("/api/materials/{$this->material->id}")->assertOk();
    }

    public function test_only_the_course_teacher_or_an_admin_changes_assignments(): void
    {
        $data = fn () => [
            'course_id' => $this->course->id, 'title' => 'New', 'description' => 'd',
            'due_date' => now()->addDays(3)->toDateString(), 'pdf_file' => $this->pdf(),
        ];
        $url = "/api/assignments/{$this->assignment->id}";

        foreach ([$this->student, $this->otherTeacher] as $user) {
            $this->actingAs($user);
            $this->postJson('/api/assignments', $data())->assertForbidden();
            $this->putJson($url, ['title' => 'X'])->assertForbidden();
            $this->deleteJson($url)->assertForbidden();
            $this->get("/teacher/assignments/{$this->assignment->id}/edit")->assertForbidden();
        }

        $this->actingAs($this->teacher);
        $this->postJson('/api/assignments', $data())->assertCreated();
        $this->putJson($url, ['title' => 'X', 'description' => 'd', 'due_date' => '2020-01-01'])->assertOk();
        Storage::assertExists('assignments/a.pdf');
        $this->deleteJson($url)->assertOk();
        Storage::assertMissing('assignments/a.pdf');
    }

    public function test_files_and_course_content_open_only_for_people_in_the_course(): void
    {
        $urls = [
            "/materials/{$this->material->id}/download",
            "/assignments/{$this->assignment->id}/download",
            "/assignments/{$this->assignment->id}",
            "/api/student/{$this->course->id}/course-content",
        ];

        foreach ($urls as $url) {
            $this->actingAs($this->outsider)->get($url)->assertForbidden();
            $this->actingAs($this->otherTeacher)->get($url)->assertForbidden();
            $this->actingAs($this->student)->get($url)->assertOk();
            $this->actingAs($this->teacher)->get($url)->assertOk();
        }
    }

    public function test_the_course_page_links_open_the_files(): void
    {
        $content = $this->actingAs($this->student)->getJson("/api/student/{$this->course->id}/course-content")->json();

        $this->get($content['materials'][0]['pdf_path'])->assertDownload('m1.pdf');
        $this->get($content['assignments'][0]['pdf_path'])->assertDownload('a1.pdf');
    }

    public function test_a_student_submits_once_and_the_progress_changes(): void
    {
        $url = "/assignments/{$this->assignment->id}/submissions";

        $this->actingAs($this->outsider)->post($url, ['submission_file' => $this->pdf()])->assertForbidden();
        $this->actingAs($this->teacher)->post($url, ['submission_file' => $this->pdf()])->assertForbidden();

        $this->actingAs($this->student);
        $this->post($url, ['submission_file' => UploadedFile::fake()->create('x.exe', 1)])->assertSessionHasErrors('submission_file');
        $this->post($url, ['submission_file' => $this->pdf()])->assertSessionHasNoErrors();
        $this->post($url, ['submission_file' => $this->pdf()])->assertSessionHasErrors('submission_file');

        $this->assertSame(1, Submission::count());
        $this->assertCount(1, Storage::files('submissions'));
        $this->getJson('/api/student/courses')->assertJsonPath('courses.0.assignments', ['count' => 1, 'submit' => 1])
            ->assertJsonPath('student_name', $this->student->name);
    }

    public function test_a_submission_opens_only_for_its_student_and_the_course_teacher(): void
    {
        $this->actingAs($this->student)->post("/assignments/{$this->assignment->id}/submissions", ['submission_file' => $this->pdf()]);
        $url = '/submissions/'.Submission::first()->id.'/download';

        $this->get($url)->assertOk();
        $this->actingAs($this->teacher)->get($url)->assertOk();
        $this->actingAs($this->outsider)->get($url)->assertForbidden();
        $this->actingAs($this->otherTeacher)->get($url)->assertForbidden();
    }

    public function test_only_the_course_teacher_grades_and_the_student_sees_it(): void
    {
        $this->actingAs($this->student)->post("/assignments/{$this->assignment->id}/submissions", ['submission_file' => $this->pdf()]);
        $id = Submission::first()->id;
        $grade = ['grade' => 'A', 'feedback' => 'Good work'];

        foreach ([$this->student, $this->outsider, $this->otherTeacher] as $user) {
            $this->actingAs($user)->putJson("/api/submissions/$id", $grade)->assertForbidden();
            $this->actingAs($user)->get("/teacher/submissions/$id/grade")->assertForbidden();
        }

        $this->actingAs($this->teacher)->get("/teacher/submissions/$id/grade")->assertOk();
        $this->putJson("/api/submissions/$id", ['grade' => ''])->assertUnprocessable();
        $this->putJson("/api/submissions/$id", $grade)->assertOk();
        $this->actingAs($this->student)->getJson("/api/student/assignments/{$this->assignment->id}/submission")->assertExactJson($grade);
    }

    public function test_the_admin_page_shows_the_real_numbers(): void
    {
        $this->actingAs($this->student)->post("/assignments/{$this->assignment->id}/submissions", ['submission_file' => $this->pdf()]);

        $this->actingAs($this->admin)->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('stats', ['teachers' => 2, 'students' => 2, 'courses' => 1, 'materials' => 1])
            ->has('charts.submissions', 7)->where('charts.submissions.6.count', 1)
            ->has('charts.enrollments', 6)->where('charts.enrollments.5.count', 1)
            ->where('charts.students', [['label' => 'C1', 'count' => 1]]));
    }

    public function test_each_user_sees_only_their_own_assignments_and_materials(): void
    {
        $this->actingAs($this->student)->getJson('/api/assignments')->assertJsonCount(1, 'data');
        $this->actingAs($this->outsider)->getJson('/api/assignments')->assertJsonCount(0, 'data');
        $this->actingAs($this->otherTeacher)->getJson('/api/materials')->assertJsonCount(0);
        $this->actingAs($this->teacher)->getJson('/api/materials')->assertJsonCount(1);
    }

    public function test_every_role_opens_its_pages(): void
    {
        $pages = [
            'admin' => ['/dashboard' => 'Dashboard', '/assignments' => 'Assignments/Index'],
            'teacher' => [
                '/dashboard' => 'TeacherDashboard', '/teacher/materials/upload' => 'Teacher/UploadMaterial',
                "/teacher/materials/{$this->material->id}" => 'Teacher/showMaterial', "/teacher/materials/{$this->material->id}/edit" => 'Teacher/editMaterial',
                '/teacher/assignments' => 'Teacher/AssignmentIndex', '/teacher/assignments/create' => 'Teacher/CreateAssignment',
                "/teacher/assignments/{$this->assignment->id}/edit" => 'Teacher/EditAssignment',
                "/teacher/assignments/{$this->assignment->id}/delete" => 'Teacher/DeleteAssignment',
            ],
            'student' => [
                '/dashboard' => 'StudentDashboard', "/student/course/{$this->course->id}" => 'Studentcourse',
                '/assignments' => 'Assignments/Index', "/assignments/{$this->assignment->id}" => 'Assignments/Show',
            ],
        ];

        foreach ($pages as $role => $list) {
            foreach ($list as $url => $page) {
                $this->actingAs($this->$role)->get($url)->assertOk()->assertInertia(fn ($p) => $p->component($page));
            }
        }
    }

    public function test_the_website_session_works_with_the_api_on_any_address(): void
    {
        $this->post('http://lms.example:9000/login', ['email' => $this->admin->email, 'password' => 'password']);
        $this->app['auth']->forgetGuards();

        $this->getJson('http://lms.example:9000/api/students', ['Referer' => 'http://lms.example:9000/students'])->assertOk();
    }

    public function test_sign_in_to_the_api_is_limited(): void
    {
        $try = fn () => $this->postJson('/api/login', ['email' => $this->student->email, 'password' => 'wrong']);

        for ($i = 0; $i < 6; $i++) {
            $try()->assertUnprocessable();
        }
        $try()->assertTooManyRequests();
    }
}
