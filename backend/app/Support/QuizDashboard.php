<?php

namespace App\Support;

use App\Http\Resources\Present;
use App\Models\Quiz;
use App\Models\QuizScore;
use App\Models\User;

/** Quizzes part of the dashboard. */
class QuizDashboard
{
    public function for(User $user): array
    {
        $list = fn ($query) => $query->with(Present::QUIZ_WITH)->withCount('questions')->withSum('questions', 'points')
            ->limit(6)->get()->map(fn ($q) => Present::quiz($q));

        if ($user->role === User::STUDENT) {
            $studentId = $user->student->student_id;

            return [
                'stats' => [
                    'open' => QuizAccess::query($user)->count(),
                    'released' => QuizScore::where('student_id', $studentId)
                        ->whereIn('quiz_id', Quiz::select('quiz_id'))->count(),
                ],
                'quizzes' => $list(QuizAccess::query($user)->orderBy('closes_at')),
            ];
        }

        $counts = QuizAccess::query($user)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $data = ['counts' => collect(Quiz::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])];

        // What needs attention first: the Head Teacher's queue, or the latest changes.
        $query = QuizAccess::query($user)->latest('updated_at')->orderByDesc('quiz_id');
        if ($user->role === User::HEAD_TEACHER) {
            $query = QuizAccess::query($user)->where('status', Quiz::FOR_REVIEW)->oldest('updated_at');
        }
        $data['quizzes'] = $list($query);

        if ($user->role === User::TEACHER) {
            $data['essays_to_check'] = \App\Models\QuizAnswer::whereNull('points')
                ->whereHas('attempt', fn ($q) => $q->whereNotNull('submitted_at')
                    ->whereIn('quiz_id', QuizAccess::query($user)->select('quiz_id')))
                ->count();
        }

        return $data;
    }
}
