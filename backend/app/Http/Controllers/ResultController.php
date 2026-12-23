<?php

namespace App\Http\Controllers;

use App\Http\Resources\Present;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizScore;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\QuizAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Scores are for the teacher and the student only; Head Teachers and the Principal never reach this. */
class ResultController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->role === User::STUDENT ? $this->studentList($request) : $this->teacherList($request);
    }

    public function show(Request $request, int $quiz)
    {
        return $request->user()->role === User::STUDENT
            ? $this->studentResult($request, $quiz)
            : $this->teacherResult($request, $quiz);
    }

    /** Writes each student's highest score where the grading system reads it. */
    public function release(Request $request, int $quiz)
    {
        $data = $request->validate(['show_answer_key' => ['required', 'boolean']]);

        DB::transaction(function () use ($request, $quiz, $data) {
            $model = QuizAccess::query($request->user())->lockForUpdate()->findOrFail($quiz);
            if ($blocker = $this->blocker($model)) {
                throw ValidationException::withMessages(['quiz' => $blocker]);
            }

            $now = now();
            $max = $model->totalPoints();
            foreach ($model->attempts()->get()->groupBy('student_id') as $studentId => $attempts) {
                $best = $this->best($attempts);
                QuizScore::create([
                    'quiz_id' => $model->quiz_id,
                    'student_id' => $studentId,
                    'section_id' => $best->section_id,
                    'subject_id' => $model->subjectGradeLevel->subject_id,
                    'subject_grade_level_id' => $model->subject_grade_level_id,
                    'trimester_id' => $model->trimester_id,
                    'school_year_id' => $model->school_year_id,
                    'component' => $model->component,
                    'score' => $best->score,
                    'max_score' => $max,
                    'released_at' => $now,
                ]);
            }
            $model->update(['results_released_at' => $now, 'show_answer_key' => $data['show_answer_key']]);
        });

        return response()->noContent();
    }

    /** Why results cannot be released yet, or null when they can. */
    private function blocker(Quiz $quiz): ?string
    {
        return match (true) {
            $quiz->results_released_at !== null => 'Results are already released.',
            ! $quiz->attempts()->exists() => 'No student has taken this quiz yet.',
            // While it is open, a released answer key could reach students who have not finished.
            $quiz->closes_at->isFuture() => 'You can release results after the closing time.',
            $quiz->attempts()->whereNull('submitted_at')->exists() => 'Some students are still finishing. Try again in a minute.',
            $quiz->attempts()->whereNull('score')->exists() => 'Check all essays first.',
            default => null,
        };
    }

    private function best(Collection $attempts): ?QuizAttempt
    {
        return $attempts->whereNotNull('score')->sortByDesc('score')->first();
    }

    private function teacherList(Request $request): array
    {
        $quizzes = QuizAccess::query($request->user())
            ->whereHas('attempts')
            ->with([...Present::QUIZ_WITH, 'attempts'])->withCount('questions')->withSum('questions', 'points')
            ->orderByDesc('closes_at')->get();

        return ['results' => $quizzes->map(fn ($q) => Present::quiz($q) + [
            'students' => $q->attempts->unique('student_id')->count(),
            'unchecked' => $q->attempts->whereNotNull('submitted_at')->whereNull('score')->count(),
            'released' => $q->results_released_at !== null,
        ])];
    }

    private function teacherResult(Request $request, int $quiz): array
    {
        $model = QuizAccess::findOrFail($request->user(), $quiz);
        $model->load([...Present::QUIZ_WITH, 'questions']);
        $attempts = $model->attempts()->with('section')->get()->groupBy('student_id');

        $sectionIds = $model->sections->pluck('section_id');
        $students = StudentProfile::with('section')
            ->where(fn ($q) => $q->whereIn('section_id', $sectionIds)->orWhereIn('student_id', $attempts->keys()))
            ->orderBy('last_name')->orderBy('first_name')->get();

        return [
            'quiz' => Present::quiz($model) + ['show_answer_key' => $model->show_answer_key],
            'released' => $model->results_released_at !== null,
            'blocker' => $this->blocker($model),
            'students' => $students->map(function (StudentProfile $s) use ($attempts) {
                $mine = $attempts->get($s->student_id, collect());
                $unchecked = $mine->contains(fn ($a) => $a->score === null);

                return [
                    'student_id' => $s->student_id,
                    'name' => "{$s->last_name}, {$s->first_name}",
                    'section' => $mine->first()?->section->section_name ?? $s->section->section_name,
                    'attempts' => $mine->count(),
                    // Not final while an attempt is running or has an unchecked essay.
                    'score' => $unchecked ? null : $this->best($mine)?->score,
                    'state' => match (true) {
                        $mine->isEmpty() => 'NOT_TAKEN',
                        $mine->contains(fn ($a) => ! $a->submitted_at) => 'ANSWERING',
                        $unchecked => 'TO_CHECK',
                        default => 'DONE',
                    },
                ];
            }),
        ];
    }

    private function studentList(Request $request): array
    {
        $studentId = $request->user()->student->student_id;
        $quizzes = Quiz::whereHas('attempts', fn ($q) => $q->where('student_id', $studentId)->whereNotNull('submitted_at'))
            ->with(Present::QUIZ_WITH)->withCount('questions')->withSum('questions', 'points')
            ->orderByDesc('closes_at')->get();
        $scores = QuizScore::where('student_id', $studentId)->get()->keyBy('quiz_id');

        return ['results' => $quizzes->map(function (Quiz $q) use ($scores) {
            $released = $q->results_released_at !== null && $scores->has($q->quiz_id);

            return Present::quiz($q) + [
                'released' => $released,
                'score' => $released ? $scores[$q->quiz_id]->score : null,
                'max_score' => $released ? $scores[$q->quiz_id]->max_score : null,
            ];
        })];
    }

    private function studentResult(Request $request, int $quiz): array
    {
        $studentId = $request->user()->student->student_id;
        $score = QuizScore::where('quiz_id', $quiz)->where('student_id', $studentId)->firstOrFail();
        $model = Quiz::whereNotNull('results_released_at')->with(Present::QUIZ_WITH)->findOrFail($quiz);

        $data = [
            'quiz' => Present::quiz($model),
            'score' => $score->score,
            'max_score' => $score->max_score,
            'review' => null,
        ];

        // The answer key goes out only after release, and only if the teacher turned it on.
        if ($model->show_answer_key) {
            $best = $this->best($model->attempts()->where('student_id', $studentId)->get());
            $answers = $best->answers()->get()->keyBy('question_id');

            $data['review'] = $model->questions()->with('choices')->get()->map(function ($q) use ($answers) {
                $answer = $answers->get($q->question_id);

                return Present::keyedQuestion($q) + [
                    'your_choice_id' => $answer?->choice_id,
                    'your_answer' => $answer?->answer_text,
                    'your_points' => $answer?->points,
                ];
            });
        }

        return $data;
    }
}
