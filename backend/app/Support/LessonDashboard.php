<?php

namespace App\Support;

use App\Http\Resources\Present;
use App\Models\LessonComment;
use App\Models\SchoolYear;
use App\Models\SubjectGradeLevel;
use App\Models\User;

/** Lessons and comments part of the dashboard. */
class LessonDashboard
{
    public function for(User $user): array
    {
        if ($user->role === User::STUDENT) {
            return $this->student($user);
        }

        // Counts ignore deleted lessons; comments on them are listed under Comments.
        $lessons = fn () => LessonAccess::query($user)->whereNull('lessons.deleted_at');
        $comments = fn () => LessonComment::whereIn('lesson_id', $lessons()->select('lesson_id'));

        $recent = $lessons()->with(Present::LESSON_WITH)
            ->withCount(['comments', 'comments as open_comments_count' => fn ($q) => $q->where('status', 'OPEN')])
            ->latest('updated_at')->orderByDesc('lesson_id')->limit(6)->get();

        $data = [
            'stats' => [
                'lessons' => $lessons()->count(),
                'open_comments' => $comments()->where('status', 'OPEN')->count(),
                'resolved_comments' => $comments()->where('status', 'RESOLVED')->count(),
                'teachers' => $lessons()->distinct()->count('teacher_id'),
            ],
            'recent_lessons' => $recent->map(fn ($l) => Present::lesson($l, true)),
            'open_comments' => $comments()->where('status', 'OPEN')->with('author', 'lesson')
                ->latest()->orderByDesc('comment_id')->limit(5)->get()
                ->map(fn ($c) => Present::comment($c) + ['lesson_title' => $c->lesson->title]),
        ];

        if ($user->role === User::TEACHER) {
            $data['stats']['subjects'] = count($user->teacher->activeSubjectGradeLevelIds());
        }

        return $data;
    }

    private function student(User $user): array
    {
        $gradeId = $user->student->section->grade_level_id;

        $subjects = SubjectGradeLevel::where('grade_level_id', $gradeId)
            ->whereHas('subject', fn ($q) => $q->where('status', 'ACTIVE'))
            ->with('subject')
            ->withCount(['lessons' => fn ($q) => $q->where('school_year_id', SchoolYear::currentId())])
            ->get()
            ->sortBy('subject.subject_name')
            ->values()
            ->map(fn ($s) => [
                'subject_id' => $s->subject_id,
                'subject' => $s->subject->subject_name,
                'description' => $s->subject->description,
                'lessons' => $s->lessons_count,
            ]);

        $recent = LessonAccess::query($user)->with(Present::LESSON_WITH)
            ->latest()->orderByDesc('lesson_id')->limit(5)->get();

        return [
            'subjects' => $subjects,
            'recent_lessons' => $recent->map(fn ($l) => Present::lesson($l, false)),
        ];
    }
}
