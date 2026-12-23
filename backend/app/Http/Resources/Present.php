<?php

namespace App\Http\Resources;

use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\Quiz;
use App\Models\QuizComment;
use App\Models\QuizQuestion;
use App\Models\SchoolYear;
use App\Models\User;

/** Shapes models into the JSON the frontend reads. */
class Present
{
    public static function user(User $user): array
    {
        $profile = $user->profile();

        $data = [
            'user_id' => $user->user_id,
            'email' => $user->email,
            'role' => $user->role,
            'first_name' => $profile?->first_name,
            'middle_name' => $profile?->middle_name,
            'last_name' => $profile?->last_name,
            'full_name' => $profile?->fullName(),
        ];

        if ($user->role === User::STUDENT && $profile) {
            $data += [
                'lrn' => $profile->lrn,
                'section_id' => $profile->section_id,
                'section_name' => $profile->section->section_name,
                'grade_level_id' => $profile->section->grade_level_id,
                'grade_level' => $profile->section->gradeLevel->name,
                // True after a new school year starts, until the student enters the new section.
                'section_outdated' => $profile->section->school_year_id !== SchoolYear::currentId(),
            ];
        }

        if ($user->role === User::HEAD_TEACHER && $profile) {
            $data += [
                'subject_id' => $profile->subject_id,
                'subject_name' => $profile->subject?->subject_name,
            ];
        }

        return $data;
    }

    public const LESSON_WITH = ['teacher', 'trimester', 'schoolYear', 'subjectGradeLevel.subject', 'subjectGradeLevel.gradeLevel'];

    /** $staff adds comment counts and the deleted flag, which students never receive. */
    public static function lesson(Lesson $l, bool $staff): array
    {
        $sgl = $l->subjectGradeLevel;

        $data = [
            'lesson_id' => $l->lesson_id,
            'title' => $l->title,
            'description' => $l->description,
            'module_number' => $l->module_number,
            'trimester_id' => $l->trimester_id,
            'trimester' => $l->trimester->name,
            'trimester_order' => $l->trimester->trimester_order,
            'school_year_id' => $l->school_year_id,
            'school_year' => $l->schoolYear?->name,
            'subject_grade_level_id' => $l->subject_grade_level_id,
            'subject_id' => $sgl->subject_id,
            'subject' => $sgl->subject->subject_name,
            'grade_level_id' => $sgl->grade_level_id,
            'grade_level' => $sgl->gradeLevel->name,
            'teacher_id' => $l->teacher_id,
            'teacher' => $l->teacher->fullName(),
            'file_name' => $l->file_name,
            'file_size' => $l->file_size,
            'created_at' => $l->created_at,
            'updated_at' => $l->updated_at,
        ];

        if ($staff) {
            $data += [
                'deleted_at' => $l->deleted_at,
                'open_comments' => $l->open_comments_count ?? 0,
                'total_comments' => $l->comments_count ?? 0,
            ];
        }

        return $data;
    }

    public static function comment(LessonComment $c): array
    {
        return [
            'comment_id' => $c->comment_id,
            'lesson_id' => $c->lesson_id,
            'message' => $c->message,
            'status' => $c->status,
            'resolved_at' => $c->resolved_at,
            'created_at' => $c->created_at,
            'author' => $c->author->profile()?->fullName() ?? $c->author->email,
            'author_role' => $c->author->role,
        ];
    }

    public const QUIZ_WITH = ['teacher', 'trimester', 'sections', 'subjectGradeLevel.subject', 'subjectGradeLevel.gradeLevel'];

    /** Safe for every role: no questions, no answer key, no scores. */
    public static function quiz(Quiz $q): array
    {
        $sgl = $q->subjectGradeLevel;

        return [
            'quiz_id' => $q->quiz_id,
            'type' => $q->type,
            'component' => $q->component,
            'title' => $q->title,
            'instructions' => $q->instructions,
            'time_limit_minutes' => $q->time_limit_minutes,
            'max_attempts' => $q->max_attempts,
            'opens_at' => $q->opens_at,
            'closes_at' => $q->closes_at,
            'status' => $q->status,
            'trimester_id' => $q->trimester_id,
            'trimester' => $q->trimester->name,
            'subject_grade_level_id' => $q->subject_grade_level_id,
            'subject' => $sgl->subject->subject_name,
            'grade_level' => $sgl->gradeLevel->name,
            'sections' => $q->sections->sortBy('section_name')->values()
                ->map(fn ($s) => ['section_id' => $s->section_id, 'section_name' => $s->section_name]),
            'teacher' => $q->teacher->fullName(),
            'question_count' => $q->questions_count ?? $q->questions->count(),
            'total_points' => (int) ($q->questions_sum_points ?? $q->questions->sum('points')),
        ];
    }

    /** With the answer key. Never send this to a student who is taking the quiz. */
    public static function keyedQuestion(QuizQuestion $question): array
    {
        return [
            'question_id' => $question->question_id,
            'type' => $question->type,
            'question_text' => $question->question_text,
            'points' => $question->points,
            'answer_text' => $question->type === 'TRUE_FALSE'
                ? $question->choices->firstWhere('is_correct', true)?->choice_text
                : $question->answer_text,
            'choices' => $question->choices->map(fn ($c) => [
                'choice_id' => $c->choice_id, 'choice_text' => $c->choice_text, 'is_correct' => $c->is_correct,
            ]),
        ];
    }

    public static function quizComment(QuizComment $c): array
    {
        return [
            'comment_id' => $c->comment_id,
            'action' => $c->action,
            'message' => $c->message,
            'created_at' => $c->created_at,
            'author' => $c->author->profile()?->fullName() ?? $c->author->email,
            'author_role' => $c->author->role,
        ];
    }
}
