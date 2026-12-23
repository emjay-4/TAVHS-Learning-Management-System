<?php

namespace App\Http\Controllers;

use App\Http\Resources\Present;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Support\QuizAccess;
use App\Support\QuizClock;
use App\Support\Scoring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The student side. Nothing here ever sends an answer key. */
class TakeQuizController extends Controller
{
    public function index(Request $request)
    {
        $student = $request->user()->student;
        $quizzes = QuizAccess::query($request->user())
            ->with(Present::QUIZ_WITH)->withCount('questions')->withSum('questions', 'points')
            ->with(['attempts' => fn ($q) => $q->where('student_id', $student->student_id)])
            ->orderBy('closes_at')->orderBy('quiz_id')->get();

        return ['quizzes' => $quizzes->map(fn ($q) => $this->card($q))];
    }

    public function show(Request $request, int $quiz)
    {
        $model = QuizAccess::findOrFail($request->user(), $quiz);
        $model->load([...Present::QUIZ_WITH, 'questions',
            'attempts' => fn ($q) => $q->where('student_id', $request->user()->student->student_id)]);

        return ['quiz' => $this->card($model)];
    }

    /** Starts a new attempt, or returns the one already running. */
    public function start(Request $request, int $quiz)
    {
        $student = $request->user()->student;

        $attempt = DB::transaction(function () use ($request, $quiz, $student) {
            $model = QuizAccess::query($request->user())->lockForUpdate()->findOrFail($quiz);
            $mine = $model->attempts()->where('student_id', $student->student_id)->get();

            if ($running = $mine->first(fn ($a) => ! $a->submitted_at)) {
                return $running;
            }
            if ($mine->count() >= $model->max_attempts) {
                throw ValidationException::withMessages(['quiz' => 'You have used all your attempts.']);
            }

            $now = now();
            $limit = $now->copy()->addMinutes($model->time_limit_minutes);

            return $model->attempts()->create([
                'student_id' => $student->student_id,
                'section_id' => $student->section_id,
                'attempt_number' => $mine->count() + 1,
                'started_at' => $now,
                'deadline_at' => $limit->min($model->closes_at),
            ]);
        });

        return response()->json(['attempt_id' => $attempt->attempt_id], 201);
    }

    public function attempt(Request $request, int $attempt)
    {
        $model = $this->own($request, $attempt);

        if ($model->submitted_at) {
            return ['submitted' => true, 'auto_submitted' => $model->auto_submitted, 'title' => $model->quiz->title];
        }

        return [
            'submitted' => false,
            'title' => $model->quiz->title,
            'instructions' => $model->quiz->instructions,
            'attempt_number' => $model->attempt_number,
            'seconds_left' => max(0, (int) now()->diffInSeconds($model->deadline_at)),
            'questions' => $model->quiz->questions()->with('choices')->get()->map(fn ($q) => [
                'question_id' => $q->question_id,
                'type' => $q->type,
                'question_text' => $q->question_text,
                'points' => $q->points,
                'choices' => $q->choices->map(fn ($c) => ['choice_id' => $c->choice_id, 'choice_text' => $c->choice_text]),
            ]),
            'answers' => $model->answers()->get(['question_id', 'choice_id', 'answer_text']),
        ];
    }

    public function save(Request $request, int $attempt)
    {
        $model = $this->own($request, $attempt);
        if (! QuizClock::acceptsAnswers($model)) {
            throw ValidationException::withMessages(['quiz' => 'This attempt is already closed.']);
        }
        $this->store($request, $model);

        return response()->noContent();
    }

    public function submit(Request $request, int $attempt)
    {
        $model = $this->own($request, $attempt);
        $onTime = QuizClock::acceptsAnswers($model);
        if ($onTime && $request->has('answers')) {
            $this->store($request, $model);
        }
        Scoring::submit($model, ! $onTime || now()->gte($model->deadline_at));

        return ['submitted' => true];
    }

    private function card(Quiz $quiz): array
    {
        $running = $quiz->attempts->first(fn ($a) => ! $a->submitted_at);

        return Present::quiz($quiz) + [
            'attempts_used' => $quiz->attempts->count(),
            'running_attempt_id' => $running?->attempt_id,
        ];
    }

    private function own(Request $request, int $id): QuizAttempt
    {
        $attempt = QuizAttempt::where('student_id', $request->user()->student->student_id)->findOrFail($id);
        abort_if($attempt->quiz->trashed(), 404, 'The teacher removed this quiz.');

        return $attempt;
    }

    private function store(Request $request, QuizAttempt $attempt): void
    {
        $data = $request->validate([
            'answers' => ['present', 'array', 'max:200'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.choice_id' => ['nullable', 'integer'],
            'answers.*.answer_text' => ['nullable', 'string', 'max:10000'],
        ]);
        $questions = $attempt->quiz->questions()->with('choices')->get()->keyBy('question_id');

        DB::transaction(function () use ($data, $attempt, $questions) {
            $locked = QuizAttempt::lockForUpdate()->findOrFail($attempt->attempt_id);
            if ($locked->submitted_at) {
                return;
            }
            foreach ($data['answers'] as $answer) {
                // Answers that do not belong to this quiz are ignored.
                if (! $question = $questions->get($answer['question_id'])) {
                    continue;
                }
                $choice = $question->choices->firstWhere('choice_id', $answer['choice_id'] ?? null);
                $locked->answers()->updateOrCreate(
                    ['question_id' => $question->question_id],
                    ['choice_id' => $choice?->choice_id, 'answer_text' => $answer['answer_text'] ?? null],
                );
            }
        });
    }
}
