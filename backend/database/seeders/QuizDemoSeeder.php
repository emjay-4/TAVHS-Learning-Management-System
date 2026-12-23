<?php

namespace Database\Seeders;

use App\Models\GradeLevel;
use App\Models\Quiz;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Trimester;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo teacher and student (the lesson app's accounts) with two sample quizzes. Never use in production. */
class QuizDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $teacher = User::firstOrCreate(
            ['email' => 'teacher@tavhs.test'],
            ['password' => 'Teachertavhs123', 'role' => User::TEACHER, 'is_active' => true],
        )->teacher()->firstOrCreate([], ['first_name' => 'Demo', 'last_name' => 'Teacher']);

        $section = Section::findOrCreateByName(GradeLevel::where('level_order', 7)->value('grade_level_id'), 'A');

        User::firstOrCreate(
            ['email' => 'student@tavhs.test'],
            ['password' => 'Studenttavhs123', 'role' => User::STUDENT, 'is_active' => true],
        )->student()->firstOrCreate([], [
            'lrn' => '100000000001', 'first_name' => 'Demo', 'last_name' => 'Student', 'section_id' => $section->section_id,
        ]);

        $this->quiz($teacher->teacher_id, $section, 'Mathematics', 'Integers Check-up', Quiz::PUBLISHED, [
            ['MULTIPLE_CHOICE', 'What is -3 + 5?', 1, null, ['2' => true, '-2' => false, '8' => false]],
            ['TRUE_FALSE', 'Zero is a positive integer.', 1, null, ['True' => false, 'False' => true]],
            ['IDENTIFICATION', 'What do you call a number less than zero?', 1, "negative\nnegative number", []],
            ['ESSAY', 'Give one real-life use of negative numbers and explain it.', 5, null, []],
        ]);
        $this->quiz($teacher->teacher_id, $section, 'Science', 'Scientific Method Quiz', Quiz::FOR_REVIEW, [
            ['TRUE_FALSE', 'A hypothesis is a testable guess.', 1, null, ['True' => true, 'False' => false]],
        ]);
    }

    private function quiz(int $teacherId, Section $section, string $subject, string $title, string $status, array $questions): void
    {
        if (Quiz::withTrashed()->where('teacher_id', $teacherId)->where('title', $title)->exists()) {
            return;
        }
        $sgl = Subject::where('subject_name', $subject)->firstOrFail()
            ->subjectGradeLevels()->where('grade_level_id', $section->grade_level_id)->firstOrFail();

        \App\Models\TeacherSubject::firstOrCreate(
            ['teacher_id' => $teacherId, 'subject_grade_level_id' => $sgl->subject_grade_level_id, 'section_id' => $section->section_id],
            ['status' => 'ACTIVE'],
        );

        $quiz = Quiz::create([
            'teacher_id' => $teacherId,
            'subject_grade_level_id' => $sgl->subject_grade_level_id,
            'trimester_id' => Trimester::where('trimester_order', 1)->value('trimester_id'),
            'school_year_id' => SchoolYear::currentId(),
            'component' => 'WRITTEN_WORKS',
            'title' => $title,
            'instructions' => 'Read each question carefully.',
            'time_limit_minutes' => 20,
            'max_attempts' => 2,
            'opens_at' => now()->subHour(),
            'closes_at' => now()->addDays(7),
            'status' => $status,
        ]);
        $quiz->sections()->attach($section->section_id);

        foreach ($questions as $i => [$type, $text, $points, $answer, $choices]) {
            $question = $quiz->questions()->create([
                'type' => $type, 'question_text' => $text, 'points' => $points, 'answer_text' => $answer, 'position' => $i + 1,
            ]);
            $position = 1;
            foreach ($choices as $choice => $correct) {
                $question->choices()->create(['choice_text' => (string) $choice, 'is_correct' => $correct, 'position' => $position++]);
            }
        }
    }
}
