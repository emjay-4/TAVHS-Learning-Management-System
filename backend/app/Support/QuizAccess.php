<?php

namespace App\Support;

use App\Models\Quiz;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Which quizzes each role may see. Every quiz lookup starts here. */
class QuizAccess
{
    public static function query(User $user): Builder
    {
        return match ($user->role) {
            // Published, inside its schedule, and assigned to the student's own section.
            User::STUDENT => Quiz::query()
                ->where('quizzes.status', Quiz::PUBLISHED)
                ->where('quizzes.school_year_id', SchoolYear::currentId())
                ->where('quizzes.opens_at', '<=', now())
                ->where('quizzes.closes_at', '>', now())
                ->whereHas('sections', fn ($q) => $q->where('sections.section_id', $user->student->section_id))
                ->whereHas('subjectGradeLevel.subject', fn ($q) => $q->where('status', 'ACTIVE')),
            User::TEACHER => Quiz::query()->where('quizzes.teacher_id', $user->teacher->teacher_id),
            // Their one subject (none assigned = nothing). Drafts are private to the teacher.
            User::HEAD_TEACHER => Quiz::query()->where('quizzes.status', '!=', Quiz::DRAFT)
                ->whereHas('subjectGradeLevel', fn ($q) => $q->where('subject_id', $user->subjectHead->subject_id ?? 0)),
            User::PRINCIPAL => Quiz::query()->where('quizzes.status', '!=', Quiz::DRAFT),
            default => Quiz::query()->whereRaw('1 = 0'),
        };
    }

    public static function findOrFail(User $user, int $id): Quiz
    {
        return static::query($user)->findOrFail($id);
    }
}
