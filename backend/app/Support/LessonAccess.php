<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Which lessons each role may see. Every lesson query starts here. */
class LessonAccess
{
    public static function query(User $user): Builder
    {
        return match ($user->role) {
            // Own grade level and the current school year only, never deleted lessons.
            User::STUDENT => Lesson::query()->where('lessons.school_year_id', SchoolYear::currentId())->whereHas('subjectGradeLevel', fn ($q) => $q
                ->where('grade_level_id', $user->student->section->grade_level_id)
                ->whereHas('subject', fn ($s) => $s->where('status', 'ACTIVE'))),
            // Own lessons. Deleted ones stay visible so their comments can be read.
            User::TEACHER => Lesson::withTrashed()->where('teacher_id', $user->teacher->teacher_id),
            // The one subject they handle (none assigned = nothing).
            User::HEAD_TEACHER => Lesson::withTrashed()->whereHas('subjectGradeLevel', fn ($q) => $q
                ->where('subject_id', $user->subjectHead->subject_id ?? 0)),
            User::PRINCIPAL => Lesson::withTrashed(),
            default => Lesson::query()->whereRaw('1 = 0'),
        };
    }

    public static function findOrFail(User $user, int|string $id): Lesson
    {
        return static::query($user)->findOrFail($id);
    }
}
