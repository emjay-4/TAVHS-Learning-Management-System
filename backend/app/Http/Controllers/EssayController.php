<?php

namespace App\Http\Controllers;

use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Support\QuizAccess;
use App\Support\Scoring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The teacher checks essays of their own quizzes. */
class EssayController extends Controller
{
    public function index(Request $request)
    {
        $checked = $request->boolean('checked');

        $answers = QuizAnswer::query()
            ->whereHas('question', fn ($q) => $q->where('type', 'ESSAY'))
            ->whereHas('attempt', fn ($q) => $q->whereNotNull('submitted_at')
                ->whereIn('quiz_id', QuizAccess::query($request->user())->select('quiz_id')))
            // Blank essays got 0 on submit and need no checking.
            ->whereNotNull('answer_text')->where('answer_text', '!=', '')
            ->when($checked, fn ($q) => $q->whereNotNull('points'), fn ($q) => $q->whereNull('points'))
            ->with(['question', 'attempt.quiz', 'attempt.student', 'attempt.section'])
            ->orderBy('attempt_id')->orderBy('question_id')->limit(200)->get();

        return ['essays' => $answers->map(fn (QuizAnswer $a) => [
            'answer_id' => $a->answer_id,
            'quiz_title' => $a->attempt->quiz->title,
            'student' => $a->attempt->student->fullName(),
            'section' => $a->attempt->section->section_name,
            'attempt_number' => $a->attempt->attempt_number,
            'question_text' => $a->question->question_text,
            'max_points' => $a->question->points,
            'answer_text' => $a->answer_text,
            'points' => $a->points,
            'released' => $a->attempt->quiz->results_released_at !== null,
        ])];
    }

    public function grade(Request $request, int $answer)
    {
        $model = QuizAnswer::whereHas('attempt', fn ($q) => $q->whereNotNull('submitted_at')
            ->whereIn('quiz_id', QuizAccess::query($request->user())->select('quiz_id')))
            ->whereHas('question', fn ($q) => $q->where('type', 'ESSAY'))
            ->findOrFail($answer);

        if ($model->attempt->quiz->results_released_at) {
            throw ValidationException::withMessages(['points' => 'Results were already released.']);
        }

        $data = $request->validate(['points' => ['required', 'numeric', 'min:0', 'max:'.$model->question->points]]);

        DB::transaction(function () use ($model, $data) {
            $attempt = QuizAttempt::lockForUpdate()->findOrFail($model->attempt_id);
            $model->update(['points' => round((float) $data['points'], 2)]);
            Scoring::total($attempt);
        });

        return response()->noContent();
    }
}
