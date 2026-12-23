<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizScore;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\QuizDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The rules of Section 7 of the Quiz System workflow. */
class QuizRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, QuizDemoSeeder::class]);
    }

    private function as(string $who): static
    {
        // Fresh from the database, so relations are never stale between requests.
        return $this->actingAs(User::where('email', "$who@tavhs.test")->firstOrFail());
    }

    private function quiz(string $title = 'Integers Check-up'): Quiz
    {
        return Quiz::withTrashed()->where('title', $title)->firstOrFail();
    }

    /** The quiz as the teacher's editor would send it back. */
    private function payload(Quiz $quiz, array $changes = []): array
    {
        $shown = $this->as('teacher')->getJson("/api/quizzes/{$quiz->quiz_id}")->assertOk()->json();

        return $changes + [
            'type' => $quiz->type, 'component' => $quiz->component, 'title' => $quiz->title,
            'instructions' => $quiz->instructions, 'subject_grade_level_id' => $quiz->subject_grade_level_id,
            'trimester_id' => $quiz->trimester_id, 'time_limit_minutes' => $quiz->time_limit_minutes,
            'max_attempts' => $quiz->max_attempts, 'show_answer_key' => false,
            'opens_at' => $quiz->opens_at->toIso8601String(), 'closes_at' => $quiz->closes_at->toIso8601String(),
            'section_ids' => $quiz->sections()->pluck('sections.section_id')->all(),
            'questions' => $shown['questions'],
        ];
    }

    private function start(): int
    {
        return $this->as('student')->postJson("/api/my-quizzes/{$this->quiz()->quiz_id}/start")->assertCreated()->json('attempt_id');
    }

    /** Every objective question right, plus an essay. */
    private function answers(string $essay = 'Temperatures below zero.'): array
    {
        return $this->quiz()->questions()->with('choices')->get()->map(fn ($q) => [
            'question_id' => $q->question_id,
            'choice_id' => $q->choices->firstWhere('is_correct', true)?->choice_id,
            'answer_text' => match ($q->type) { 'IDENTIFICATION' => '  Negative   NUMBER ', 'ESSAY' => $essay, default => null },
        ])->all();
    }

    public function test_rule_1_student_sees_only_published_quizzes_of_own_section_within_schedule(): void
    {
        $id = $this->quiz()->quiz_id;
        $this->as('student')->getJson('/api/my-quizzes')->assertOk()->assertJsonCount(1, 'quizzes');
        $this->as('student')->getJson('/api/quizzes')->assertForbidden();

        $this->quiz()->update(['opens_at' => now()->addHour()]);
        $this->as('student')->getJson('/api/my-quizzes')->assertJsonCount(0, 'quizzes');
        $this->as('student')->postJson("/api/my-quizzes/$id/start")->assertNotFound();

        $this->quiz()->update(['opens_at' => now()->subHour()]);
        $other = Section::findOrCreateByName(1, 'B');
        User::where('email', 'student@tavhs.test')->first()->student->update(['section_id' => $other->section_id]);
        $this->as('student')->getJson('/api/my-quizzes')->assertJsonCount(0, 'quizzes');
        $this->as('student')->getJson("/api/my-quizzes/$id")->assertNotFound();
    }

    public function test_rule_2_no_new_attempt_after_all_are_used(): void
    {
        foreach ([1, 2] as $n) {
            $attempt = $this->start();
            $this->assertSame($attempt, $this->start(), 'starting again resumes the running attempt');
            $this->as('student')->postJson("/api/attempts/$attempt/submit", ['answers' => []])->assertOk();
        }
        $this->as('student')->postJson("/api/my-quizzes/{$this->quiz()->quiz_id}/start")->assertUnprocessable();
    }

    public function test_rules_3_7_8_keys_essays_and_released_scores(): void
    {
        $quiz = $this->quiz();
        $attempt = $this->start();

        $taking = $this->as('student')->getJson("/api/attempts/$attempt")->assertOk()->getContent();
        $this->assertStringNotContainsString('is_correct', $taking);
        $this->assertStringNotContainsString('answer_text', $taking);

        $this->as('student')->postJson("/api/attempts/$attempt/submit", ['answers' => $this->answers()])->assertOk();
        $this->assertNull(QuizAttempt::find($attempt)->score, 'an unchecked essay does not count as 0');
        $this->as('student')->getJson("/api/results/{$quiz->quiz_id}")->assertNotFound();
        $this->as('student')->getJson('/api/results')->assertJsonPath('results.0.score', null);

        $release = "/api/results/{$quiz->quiz_id}/release";
        $this->as('teacher')->postJson($release, ['show_answer_key' => false])->assertUnprocessable(); // still open
        $this->travel(8)->days();
        $this->as('teacher')->postJson($release, ['show_answer_key' => false])->assertUnprocessable(); // essay unchecked
        $this->assertSame(0, QuizScore::count());

        $essay = $this->as('teacher')->getJson('/api/essays')->assertJsonCount(1, 'essays')->json('essays.0.answer_id');
        $this->as('teacher')->putJson("/api/essays/$essay", ['points' => 6])->assertUnprocessable();
        $this->as('teacher')->putJson("/api/essays/$essay", ['points' => 4])->assertNoContent();
        $this->assertSame(7.0, QuizAttempt::find($attempt)->score);

        $this->as('teacher')->postJson($release, ['show_answer_key' => false])->assertNoContent();
        $score = QuizScore::sole();
        $this->assertSame([7.0, 8.0, 'WRITTEN_WORKS'], [$score->score, $score->max_score, $score->component]);
        $this->as('student')->getJson("/api/results/{$quiz->quiz_id}")->assertOk()
            ->assertJsonPath('score', 7)->assertJsonPath('review', null);

        $quiz->update(['show_answer_key' => true]);
        $this->as('student')->getJson("/api/results/{$quiz->quiz_id}")->assertJsonCount(4, 'review')
            ->assertJsonPath('review.0.choices.0.is_correct', true);

        // Released quizzes are frozen.
        $this->as('teacher')->deleteJson("/api/quizzes/{$quiz->quiz_id}")->assertUnprocessable();
        $this->as('teacher')->putJson("/api/essays/$essay", ['points' => 5])->assertUnprocessable();
    }

    public function test_highest_score_counts(): void
    {
        $first = $this->start();
        $this->as('student')->postJson("/api/attempts/$first/submit", ['answers' => $this->answers('')])->assertOk();
        $second = $this->start();
        $this->as('student')->postJson("/api/attempts/$second/submit", ['answers' => []])->assertOk();

        $this->travel(8)->days();
        $this->as('teacher')->postJson("/api/results/{$this->quiz()->quiz_id}/release", ['show_answer_key' => false])->assertNoContent();
        $this->assertSame(3.0, QuizScore::sole()->score);
    }

    public function test_time_limit_submits_what_was_answered(): void
    {
        $attempt = $this->start();
        $this->as('student')->putJson("/api/attempts/$attempt/answers", ['answers' => $this->answers('')])->assertNoContent();

        $this->travel(21)->minutes();
        $this->as('student')->putJson("/api/attempts/$attempt/answers", ['answers' => []])->assertUnprocessable();
        $this->as('student')->getJson("/api/attempts/$attempt")->assertJsonPath('submitted', true)->assertJsonPath('auto_submitted', true);
        $this->assertSame(3.0, QuizAttempt::find($attempt)->score);
    }

    public function test_quiz_closes_by_itself(): void
    {
        $this->travel(8)->days();
        $this->as('teacher')->getJson("/api/quizzes/{$this->quiz()->quiz_id}")->assertJsonPath('quiz.status', 'CLOSED');
    }

    public function test_rule_4_teacher_creates_only_for_own_subjects_and_sections(): void
    {
        $payload = $this->payload($this->quiz(), ['title' => 'New one']);
        $this->as('teacher')->postJson('/api/quizzes', $payload)->assertCreated();

        $other = Section::findOrCreateByName(1, 'B');
        $this->as('teacher')->postJson('/api/quizzes', ['section_ids' => [$other->section_id]] + $payload)->assertUnprocessable();
        $this->as('teacher')->postJson('/api/quizzes', ['subject_grade_level_id' => 1] + $payload)->assertUnprocessable();
        $this->as('student')->postJson('/api/quizzes', $payload)->assertForbidden();
    }

    public function test_rule_5_review_then_publish_and_editing_returns_to_review(): void
    {
        $payload = $this->payload($this->quiz('Scientific Method Quiz'), ['title' => 'Draft quiz']);
        $id = $this->as('teacher')->postJson('/api/quizzes', $payload)->assertCreated()->json('quiz_id');
        $this->as('head.science')->getJson("/api/quizzes/$id")->assertNotFound(); // drafts are private
        $this->as('teacher')->postJson("/api/quizzes/$id/publish")->assertUnprocessable();
        $this->as('teacher')->postJson("/api/quizzes/$id/submit")->assertOk()->assertJsonPath('status', 'FOR_REVIEW');

        $review = "/api/quizzes/$id/review";
        $this->as('head.science')->postJson($review, ['action' => 'REVISION_REQUESTED', 'revision' => 1])->assertUnprocessable();
        $this->as('head.science')->postJson($review, ['action' => 'REVISION_REQUESTED', 'revision' => 1, 'message' => 'Add one.'])->assertOk();
        $this->as('teacher')->putJson("/api/quizzes/$id", $payload)->assertOk()->assertJsonPath('status', 'REVISION_REQUESTED');
        $this->as('teacher')->postJson("/api/quizzes/$id/submit")->assertOk();
        // The Head Teacher was looking at an older version.
        $this->as('head.science')->postJson($review, ['action' => 'APPROVED', 'revision' => 1])->assertUnprocessable();
        $this->as('head.science')->postJson($review, ['action' => 'APPROVED', 'revision' => 2])->assertOk();
        $this->as('teacher')->postJson("/api/quizzes/$id/publish")->assertOk()->assertJsonPath('status', 'PUBLISHED');
        $this->as('teacher')->putJson("/api/quizzes/$id", $payload)->assertOk()->assertJsonPath('status', 'FOR_REVIEW');
    }

    public function test_rejected_quiz_returns_to_draft_when_reworked(): void
    {
        $quiz = $this->quiz('Scientific Method Quiz');
        $this->as('head.science')->postJson("/api/quizzes/{$quiz->quiz_id}/review",
            ['action' => 'REJECTED', 'revision' => 1, 'message' => 'Too short.'])->assertOk();
        $this->as('teacher')->putJson("/api/quizzes/{$quiz->quiz_id}", $this->payload($quiz))->assertJsonPath('status', 'DRAFT');
    }

    public function test_questions_cannot_change_once_a_student_has_started(): void
    {
        $quiz = $this->quiz();
        $this->start();
        $payload = $this->payload($quiz);
        $changed = $payload;
        $changed['questions'][0]['points'] = 2;
        $this->as('teacher')->putJson("/api/quizzes/{$quiz->quiz_id}", $changed)->assertUnprocessable();
        // Other details can still change, and the quiz goes back to review.
        $this->as('teacher')->putJson("/api/quizzes/{$quiz->quiz_id}", ['title' => 'Renamed'] + $payload)
            ->assertOk()->assertJsonPath('status', 'FOR_REVIEW');
    }

    public function test_rules_6_and_9_head_teacher_and_principal_limits(): void
    {
        $quiz = $this->quiz();
        $this->as('head.math')->getJson('/api/quizzes')->assertJsonCount(1, 'quizzes');
        $this->as('head.english')->getJson('/api/quizzes')->assertJsonCount(0, 'quizzes');
        $this->as('head.english')->getJson("/api/quizzes/{$quiz->quiz_id}")->assertNotFound();
        foreach (['head.math', 'principal'] as $who) {
            $this->as($who)->getJson('/api/results')->assertForbidden();
            $this->as($who)->getJson('/api/essays')->assertForbidden();
            $this->as($who)->putJson("/api/quizzes/{$quiz->quiz_id}", [])->assertForbidden();
            $this->as($who)->deleteJson("/api/quizzes/{$quiz->quiz_id}")->assertForbidden();
        }
        $this->as('principal')->getJson('/api/quizzes')->assertJsonCount(2, 'quizzes');
        $this->as('principal')->postJson("/api/quizzes/{$quiz->quiz_id}/comments", ['message' => 'Check item 1.'])->assertCreated();
        $this->assertSame('PUBLISHED', $this->quiz()->status, 'a comment never blocks a quiz');
    }

    public function test_every_dashboard_and_list_loads(): void
    {
        foreach (['student', 'teacher', 'head.math', 'principal'] as $who) {
            $this->as($who)->getJson('/api/dashboard')->assertOk();
            $this->as($who)->getJson('/api/lookups')->assertOk();
            $this->as($who)->getJson('/api/me')->assertOk();
        }
        $this->start();
        $this->as('teacher')->getJson('/api/results')->assertOk()->assertJsonCount(1, 'results');
        $this->as('teacher')->getJson("/api/results/{$this->quiz()->quiz_id}")->assertOk()->assertJsonPath('students.0.state', 'ANSWERING');
        $this->as('teacher')->getJson('/api/loads')->assertOk()->assertJsonCount(2, 'loads');
    }
}
