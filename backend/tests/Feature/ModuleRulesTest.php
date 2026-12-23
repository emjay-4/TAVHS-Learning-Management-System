<?php

namespace Tests\Feature;

use App\Models\GradeLevel;
use App\Models\Lesson;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The 11 rules of Section 8 of the Module Learning design. */
class ModuleRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
    }

    private function user(string $email): User
    {
        return User::where('email', "$email@tavhs.test")->firstOrFail();
    }

    private function lesson(string $title = 'Fractions and Decimals'): Lesson
    {
        return Lesson::withTrashed()->where('title', $title)->firstOrFail();
    }

    private function registration(array $extra = []): array
    {
        return $extra + [
            'role' => 'STUDENT', 'first_name' => 'Ana', 'last_name' => 'Cruz', 'email' => 'ana@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123', 'lrn' => '123456789012',
            'grade_level_id' => 1, 'section_name' => 'Rizal',
        ];
    }

    private function upload(array $extra = []): array
    {
        return $extra + [
            'subject_grade_level_id' => $this->lesson()->subject_grade_level_id,
            'trimester_id' => 1, 'title' => 'New module',
            'file' => UploadedFile::fake()->create('m.pdf', 100, 'application/pdf'),
        ];
    }

    public function test_student_sees_only_own_grade_and_never_comments_or_deleted_lessons(): void
    {
        $student = $this->user('student');
        $id = $this->lesson()->lesson_id;

        $this->actingAs($student)->getJson('/api/lessons')->assertOk()->assertJsonCount(3, 'lessons')
            ->assertJsonMissingPath('lessons.0.open_comments');
        $this->actingAs($student)->getJson("/api/lessons/$id")->assertOk()->assertJsonMissingPath('comments');
        $this->actingAs($student)->getJson('/api/comments')->assertForbidden();

        $grade8 = Section::findOrCreateByName(GradeLevel::where('level_order', 8)->value('grade_level_id'), 'A');
        $student->student->update(['section_id' => $grade8->section_id]);
        $student = $this->user('student');
        $this->actingAs($student)->getJson('/api/lessons')->assertJsonCount(0, 'lessons');
        $this->actingAs($student)->getJson("/api/lessons/$id")->assertNotFound();
        $this->actingAs($student)->get("/api/lessons/$id/file")->assertNotFound();

        $student->student->update(['section_id' => Section::first()->section_id]);
        $this->lesson()->delete();
        $this->actingAs($this->user('student'))->getJson("/api/lessons/$id")->assertNotFound();
        $this->actingAs($this->user('teacher'))->getJson("/api/lessons/$id")->assertOk();
        $this->actingAs($this->user('principal'))->getJson("/api/lessons/$id")->assertOk();
    }

    public function test_teacher_posts_only_to_own_classes_and_changes_only_own_lessons(): void
    {
        $teacher = $this->user('teacher');
        $this->actingAs($teacher)->postJson('/api/lessons', $this->upload())->assertCreated();

        $other = Subject::where('subject_name', 'English')->first()->subjectGradeLevels()->first();
        $this->actingAs($teacher)->postJson('/api/lessons', $this->upload(['subject_grade_level_id' => $other->subject_grade_level_id]))
            ->assertJsonValidationErrors('subject_grade_level_id');

        $rival = User::create(['email' => 'rival@tavhs.test', 'password' => 'password123', 'role' => 'TEACHER', 'is_active' => true]);
        $rival->teacher()->create(['first_name' => 'R', 'last_name' => 'T']);
        $id = $this->lesson()->lesson_id;
        $this->actingAs($rival)->deleteJson("/api/lessons/$id")->assertNotFound();
        $this->actingAs($rival)->postJson("/api/lessons/$id", $this->upload())->assertNotFound();

        // The section already has a teacher for this subject.
        $load = $teacher->teacher->loads()->first();
        $this->actingAs($rival)->postJson('/api/teacher-subjects', [
            'subject_grade_level_id' => $load->subject_grade_level_id, 'section_ids' => [$load->section_id],
        ])->assertJsonValidationErrors('section_ids');

        $this->actingAs($teacher)->deleteJson("/api/lessons/$id")->assertNoContent();
        $this->assertSoftDeleted('lessons', ['lesson_id' => $id]);
    }

    public function test_only_pdf_up_to_20_mb(): void
    {
        $teacher = $this->user('teacher');
        $this->actingAs($teacher)->postJson('/api/lessons', $this->upload(['file' => UploadedFile::fake()->create('a.docx', 10)]))
            ->assertJsonValidationErrors('file');
        $this->actingAs($teacher)->postJson('/api/lessons', $this->upload(['file' => UploadedFile::fake()->create('a.pdf', 20481, 'application/pdf')]))
            ->assertJsonValidationErrors('file');
    }

    public function test_comment_and_resolve_rules(): void
    {
        $id = $this->lesson()->lesson_id;

        $this->actingAs($this->user('head.science'))->postJson("/api/lessons/$id/comments", ['message' => 'x'])->assertNotFound();
        $this->actingAs($this->user('teacher'))->postJson("/api/lessons/$id/comments", ['message' => 'x'])->assertForbidden();
        $comment = $this->actingAs($this->user('head.math'))
            ->postJson("/api/lessons/$id/comments", ['message' => 'Page 2 is wrong.'])->assertCreated()->json('comment.comment_id');
        $this->actingAs($this->user('principal'))->postJson("/api/lessons/$id/comments", ['message' => 'Noted.'])->assertCreated();

        $this->actingAs($this->user('head.math'))->patchJson("/api/comments/$comment/resolve")->assertForbidden();
        $this->actingAs($this->user('teacher'))->getJson('/api/dashboard')->assertJsonPath('lessons.stats.open_comments', 2);
        $this->actingAs($this->user('teacher'))->patchJson("/api/comments/$comment/resolve")
            ->assertOk()->assertJsonPath('comment.status', 'RESOLVED');
    }

    public function test_only_head_teachers_add_subjects_and_edit_their_own(): void
    {
        $head = $this->user('head.math');
        $body = ['subject_name' => 'Life and Works of Rizal', 'grade_level_ids' => [1]];

        $this->actingAs($this->user('principal'))->postJson('/api/subjects', $body)->assertForbidden();
        $this->actingAs($head)->postJson('/api/subjects', $body)->assertCreated();

        $science = Subject::where('subject_name', 'Science')->value('subject_id');
        $this->actingAs($head)->putJson("/api/subjects/$science", ['subject_name' => 'Hack'])->assertForbidden();
        $this->actingAs($head)->putJson("/api/subjects/{$head->subjectHead->subject_id}", ['subject_name' => 'Math'])->assertNoContent();
    }

    public function test_registration_login_and_uniqueness(): void
    {
        $this->postJson('/api/register', $this->registration(['role' => 'PRINCIPAL']))->assertJsonValidationErrors('role');

        $headers = ['Origin' => 'http://localhost:3000'];
        $this->postJson('/api/register', $this->registration(), $headers)->assertCreated();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/register', $this->registration(), $headers)->assertJsonValidationErrors(['email', 'lrn']);
        $this->postJson('/api/login', ['login' => '123456789012', 'password' => 'password123'], $headers)->assertOk();
        $this->postJson('/api/login', ['login' => 'ana@example.com', 'password' => 'nope'], $headers)->assertStatus(422);

        User::where('email', 'ana@example.com')->update(['is_active' => false]);
        $this->postJson('/api/login', ['login' => 'ana@example.com', 'password' => 'password123'], $headers)->assertStatus(422);
    }

    public function test_students_create_sections_for_grades_7_to_12(): void
    {
        $this->assertSame([7, 8, 9, 10, 11, 12], GradeLevel::orderBy('level_order')->pluck('level_order')->all());
        $grade12 = GradeLevel::where('level_order', 12)->value('grade_level_id');
        $headers = ['Origin' => 'http://localhost:3000'];

        foreach ([['Sampaguita', 'a@example.com', '111111111111'], ['  section  SAMPAGUITA ', 'b@example.com', '222222222222']] as [$name, $email, $lrn]) {
            $this->app['auth']->forgetGuards();
            $this->postJson('/api/register', $this->registration([
                'grade_level_id' => $grade12, 'section_name' => $name, 'email' => $email, 'lrn' => $lrn,
            ]), $headers)->assertCreated()->assertJsonPath('user.section_name', 'Sampaguita');
        }

        $this->assertSame(1, Section::where('grade_level_id', $grade12)->count());

        // A rejected registration must not leave a section behind.
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/register', $this->registration(['section_name' => 'Ghost', 'lrn' => '1']), $headers)->assertStatus(422);
        $this->assertDatabaseMissing('sections', ['section_name' => 'Ghost']);
    }

    public function test_lessons_belong_to_a_school_year(): void
    {
        $id = $this->lesson()->lesson_id;
        $this->actingAs($this->user('principal'))->getJson("/api/lessons/$id")->assertJsonPath('lesson.school_year', '2026-2027');
        $this->actingAs($this->user('teacher'))->postJson('/api/school-years')->assertForbidden();

        $this->actingAs($this->user('principal'))->postJson('/api/school-years')->assertCreated();
        $this->assertSame(1, SchoolYear::where('is_active', true)->count());

        // Students see the new year only; staff can still look up the old one.
        $this->actingAs($this->user('student'))->getJson('/api/lessons')->assertJsonCount(0, 'lessons');
        $this->actingAs($this->user('student'))->getJson("/api/lessons/$id")->assertNotFound();
        $this->actingAs($this->user('student'))->getJson('/api/me')->assertJsonPath('user.section_outdated', true);
        $old = SchoolYear::where('name', '2026-2027')->value('school_year_id');
        $this->actingAs($this->user('principal'))->getJson("/api/lessons?school_year_id=$old")->assertJsonCount(3, 'lessons');
        $this->actingAs($this->user('teacher'))->getJson('/api/teacher-subjects')->assertJsonCount(0, 'loads');

        $this->actingAs($this->user('principal'))->patchJson("/api/school-years/$old/activate")->assertNoContent();
        $this->actingAs($this->user('student'))->getJson('/api/lessons')->assertJsonCount(3, 'lessons');
    }

    public function test_only_the_principal_manages_head_teachers(): void
    {
        $body = [
            'first_name' => 'New', 'last_name' => 'Head', 'email' => 'new.head@tavhs.test', 'password' => 'password123',
            'subject_id' => Subject::create(['subject_name' => 'Rizal', 'status' => 'ACTIVE'])->subject_id,
        ];
        $math = $this->user('head.math')->subjectHead;

        $this->actingAs($this->user('head.math'))->postJson('/api/head-teachers', $body)->assertForbidden();
        $this->actingAs($this->user('principal'))->postJson('/api/head-teachers', ['subject_id' => $math->subject_id] + $body)
            ->assertJsonValidationErrors('subject_id');
        $this->actingAs($this->user('principal'))->postJson('/api/head-teachers', $body)->assertCreated();

        // Switching someone off frees their subject.
        $this->actingAs($this->user('principal'))
            ->putJson("/api/head-teachers/{$math->subject_head_id}", ['subject_id' => $math->subject_id, 'is_active' => false])
            ->assertNoContent();
        $this->assertNull($math->fresh()->subject_id);
        $this->assertFalse($this->user('head.math')->is_active);
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/lessons')->assertUnauthorized();
    }
}
