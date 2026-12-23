<?php

namespace Tests\Feature;

use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\SubjectGradeLevel;
use App\Models\TeacherSubject;
use App\Models\User;
use App\Support\Grading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GradingRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private User $other;

    private TeacherSubject $load;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\SchoolSetupSeeder::class);

        $gradeId = GradeLevel::where('level_order', 7)->value('grade_level_id');
        $section = Section::findOrCreateByName($gradeId, 'A');
        $sgl = SubjectGradeLevel::where('grade_level_id', $gradeId)->firstOrFail();

        $this->teacher = $this->account('t@test.ph', User::TEACHER);
        $this->teacher->teacher()->create(['first_name' => 'Tess', 'last_name' => 'Cruz']);
        $this->load = TeacherSubject::create([
            'teacher_id' => $this->teacher->teacher->teacher_id,
            'subject_grade_level_id' => $sgl->subject_grade_level_id,
            'section_id' => $section->section_id,
            'status' => 'ACTIVE',
        ]);

        foreach (['student' => '100000000001', 'other' => '100000000002'] as $name => $lrn) {
            $this->{$name} = $this->account("{$name}@test.ph", User::STUDENT);
            $this->{$name}->student()->create(['first_name' => ucfirst($name), 'last_name' => 'Reyes', 'lrn' => $lrn, 'section_id' => $section->section_id]);
        }
    }

    private function account(string $email, string $role): User
    {
        return User::create(['email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    private function openRecord(): int
    {
        return $this->actingAs($this->teacher)->postJson('/api/class-records', [
            'teacher_subject_id' => $this->load->teacher_subject_id, 'trimester_id' => 1,
        ])->assertOk()->json('class_record_id');
    }

    private function weights(int $ww = 30, int $pt = 50, int $ta = 20)
    {
        return $this->actingAs($this->teacher)->putJson('/api/weights', [
            'subject_grade_level_id' => $this->load->subject_grade_level_id,
            'written_works' => $ww, 'performance_tasks' => $pt, 'trimestral_assessment' => $ta,
        ]);
    }

    private function addItem(int $record, string $component): string
    {
        $data = $this->actingAs($this->teacher)->postJson("/api/class-records/{$record}/items", [
            'component' => $component, 'title' => $component, 'max_score' => 100,
        ])->assertOk()->json();

        return collect($data['columns'])->last()['key'];
    }

    private function score(int $record, string $key, User $student, ?float $score, bool $excused = false)
    {
        return $this->actingAs($this->teacher)->putJson("/api/class-records/{$record}/scores", [
            'key' => $key, 'student_id' => $student->student->student_id, 'score' => $score, 'excused' => $excused,
        ]);
    }

    /** A released quiz worth 100 points, taken only by $this->student. */
    private function quiz(int $record, bool $released = true, float $score = 85): int
    {
        $r = DB::table('class_records')->where('class_record_id', $record)->first();
        $id = DB::table('quizzes')->insertGetId([
            'teacher_id' => $r->teacher_id, 'subject_grade_level_id' => $r->subject_grade_level_id,
            'trimester_id' => $r->trimester_id, 'school_year_id' => $r->school_year_id, 'component' => 'WRITTEN_WORKS',
            'title' => 'Quiz', 'time_limit_minutes' => 10, 'opens_at' => now()->subDay(), 'closes_at' => now()->subHour(),
            'status' => 'CLOSED', 'results_released_at' => $released ? now() : null,
        ], 'quiz_id');
        DB::table('quiz_sections')->insert(['quiz_id' => $id, 'section_id' => $r->section_id]);
        DB::table('quiz_questions')->insert(['quiz_id' => $id, 'type' => 'ESSAY', 'question_text' => 'Q', 'points' => 100, 'position' => 1]);
        if ($released) {
            DB::table('quiz_scores')->insert([
                'quiz_id' => $id, 'student_id' => $this->student->student->student_id, 'section_id' => $r->section_id,
                'subject_id' => SubjectGradeLevel::find($r->subject_grade_level_id)->subject_id,
                'subject_grade_level_id' => $r->subject_grade_level_id, 'trimester_id' => $r->trimester_id,
                'school_year_id' => $r->school_year_id, 'component' => 'WRITTEN_WORKS',
                'score' => $score, 'max_score' => 100, 'released_at' => now(),
            ]);
        }

        return $id;
    }

    /** Both students complete, with the workflow's example: 85, 90, 80. */
    private function filledRecord(): array
    {
        $record = $this->openRecord();
        $this->weights()->assertNoContent();
        $this->quiz($record);
        $ww = Grading::columns(\App\Models\ClassRecord::find($record))->first()['key'];
        $pt = $this->addItem($record, 'PERFORMANCE_TASKS');
        $ta = $this->addItem($record, 'TRIMESTRAL_ASSESSMENT');
        foreach ([$this->student, $this->other] as $s) {
            $this->score($record, $pt, $s, 90)->assertOk();
            $this->score($record, $ta, $s, 80)->assertOk();
        }
        $this->score($record, $ww, $this->other, 0)->assertOk();

        return [$record, $ww, $pt];
    }

    public function test_transmutation_table(): void
    {
        foreach ([100 => 100, 99.99 => 99, 98.4 => 99, 98.39 => 98, 86.5 => 91, 61.6 => 76, 61.59 => 75, 60 => 75, 59.99 => 74, 56 => 74, 4 => 61, 3.99 => 60, 0 => 60] as $initial => $final) {
            $this->assertSame($final, Grading::transmute((float) $initial), "initial {$initial}");
        }
        $this->assertSame(98, Grading::transmute(98.39));
        $this->assertSame(91, Grading::transmute(86.5));
    }

    public function test_grade_is_computed_published_and_shown_only_to_its_owner(): void
    {
        [$record] = $this->filledRecord();

        $this->actingAs($this->student)->getJson('/api/my-grades')->assertOk()->assertJsonCount(0, 'grades');
        $this->actingAs($this->teacher)->postJson("/api/class-records/{$record}/publish")->assertOk();

        $mine = $this->actingAs($this->student)->getJson('/api/my-grades')->assertOk()->assertJsonCount(1, 'grades')->json('grades.0');
        $this->assertSame(86.5, (float) $mine['initial_grade']);
        $this->assertSame(91, $mine['final_grade']);
        $this->assertSame('Passed', $mine['remark']);
        $this->assertCount(3, $mine['breakdown']['items']);
    }

    public function test_missing_work_blocks_publishing_until_scored_or_excused(): void
    {
        $record = $this->openRecord();
        $this->weights()->assertNoContent();
        $this->quiz($record);
        $pt = $this->addItem($record, 'PERFORMANCE_TASKS');
        $ta = $this->addItem($record, 'TRIMESTRAL_ASSESSMENT');
        foreach ([$this->student, $this->other] as $s) {
            $this->score($record, $pt, $s, 90);
            $this->score($record, $ta, $s, 80);
        }

        $this->actingAs($this->teacher)->postJson("/api/class-records/{$record}/publish")->assertStatus(422);
    }

    public function test_weights_must_total_100(): void
    {
        $this->openRecord();
        $this->weights(30, 50, 10)->assertStatus(422);
    }

    public function test_unreleased_quiz_scores_do_not_appear(): void
    {
        $record = $this->openRecord();
        $this->quiz($record, false);

        $this->actingAs($this->teacher)->getJson("/api/class-records/{$record}")->assertOk()->assertJsonCount(0, 'columns');
    }

    public function test_changes_after_publishing_are_logged_and_quiz_scores_untouched(): void
    {
        [$record, $ww] = $this->filledRecord();
        $this->actingAs($this->teacher)->postJson("/api/class-records/{$record}/publish")->assertOk();
        $this->assertDatabaseCount('grade_changes', 0);

        $this->score($record, $ww, $this->student, 100)->assertOk()->assertJsonCount(1, 'changes')->assertJsonPath('outdated', 0);

        $this->assertDatabaseHas('grade_changes', ['user_id' => $this->teacher->user_id, 'old_initial' => 86.5, 'new_initial' => 91]);
        $this->assertDatabaseHas('quiz_scores', ['student_id' => $this->student->student->student_id, 'score' => 85]);

        $this->weights(20, 60, 20)->assertNoContent();
        $this->assertDatabaseHas('grade_changes', ['reason' => 'Component weights changed']);
    }

    public function test_a_quiz_released_after_publishing_waits_for_the_teacher(): void
    {
        [$record] = $this->filledRecord();
        $this->actingAs($this->teacher)->postJson("/api/class-records/{$record}/publish")->assertOk();
        $this->quiz($record, true, 50);

        $this->actingAs($this->teacher)->getJson("/api/class-records/{$record}")->assertJsonPath('outdated', 2);
        $this->assertDatabaseCount('grade_changes', 0);
    }

    public function test_role_limits(): void
    {
        [$record] = $this->filledRecord();

        $head = $this->account('h@test.ph', User::HEAD_TEACHER);
        $head->subjectHead()->create(['first_name' => 'Hana', 'last_name' => 'Lim']);
        // Head Teachers use the lesson and quiz pages, but never see grades.
        $this->actingAs($head)->getJson('/api/dashboard')->assertOk()->assertJsonPath('grades', null);
        foreach (['class-records', "class-records/{$record}", 'weights', 'my-grades', 'reports'] as $path) {
            $this->actingAs($head)->getJson("/api/{$path}")->assertForbidden();
        }

        $principal = $this->account('p@test.ph', User::PRINCIPAL);
        $principal->principal()->create(['first_name' => 'Pia', 'last_name' => 'Santos']);
        $this->actingAs($principal)->getJson('/api/reports')->assertOk()->assertJsonPath('summary.grades', 0);
        $this->actingAs($principal)->postJson("/api/class-records/{$record}/publish")->assertForbidden();

        $this->actingAs($this->teacher)->postJson("/api/class-records/{$record}/publish")->assertOk();
        $this->actingAs($principal)->getJson('/api/reports?trimester_id=1')->assertJsonPath('summary.grades', 2)->assertJsonPath('summary.failed', 0);
        $this->actingAs($this->student)->getJson('/api/reports')->assertForbidden();
        $this->actingAs($this->student)->getJson("/api/class-records/{$record}")->assertForbidden();

        $stranger = $this->account('s@test.ph', User::TEACHER);
        $stranger->teacher()->create(['first_name' => 'Sam', 'last_name' => 'Go']);
        $this->actingAs($stranger)->getJson("/api/class-records/{$record}")->assertForbidden();
    }
}
