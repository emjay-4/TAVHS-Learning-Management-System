<?php

namespace App\Http\Controllers;

use App\Http\Resources\Present;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\User;
use App\Support\QuizAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Quizzes as staff see them. Only the teacher who owns a quiz can change it. */
class QuizController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Quiz::STATUSES)],
            'subject_id' => ['nullable', 'integer'],
            'grade_level_id' => ['nullable', 'integer'],
            'trimester_id' => ['nullable', 'integer'],
        ]);

        $query = QuizAccess::query($request->user())
            ->with(Present::QUIZ_WITH)->withCount('questions')->withSum('questions', 'points')
            ->latest('updated_at')->orderByDesc('quiz_id');

        if (! empty($f['q'])) {
            $query->where('title', 'like', '%'.addcslashes($f['q'], '%_\\').'%');
        }
        foreach (['status', 'trimester_id'] as $key) {
            if (! empty($f[$key])) {
                $query->where($key, $f[$key]);
            }
        }
        foreach (['subject_id', 'grade_level_id'] as $key) {
            if (! empty($f[$key])) {
                $query->whereHas('subjectGradeLevel', fn ($q) => $q->where($key, $f[$key]));
            }
        }

        return ['quizzes' => $query->get()->map(fn ($q) => Present::quiz($q))];
    }

    public function show(Request $request, int $quiz)
    {
        $model = QuizAccess::findOrFail($request->user(), $quiz);
        $model->load([...Present::QUIZ_WITH, 'questions.choices', 'comments.author']);

        $data = [
            'quiz' => Present::quiz($model) + ['revision' => $model->revision, 'show_answer_key' => $model->show_answer_key],
            'questions' => $model->questions->map(fn ($q) => Present::keyedQuestion($q)),
            'comments' => $model->comments->map(fn ($c) => Present::quizComment($c)),
        ];

        if ($request->user()->role === User::TEACHER) {
            $data['started'] = $model->attempts()->exists();
            $data['released'] = $model->results_released_at !== null;
        }

        return $data;
    }

    /** The teacher's subjects, grade levels and sections for the current school year. */
    public function loads(Request $request)
    {
        $loads = $request->user()->teacher->loads()->where('status', 'ACTIVE')
            ->whereHas('section', fn ($q) => $q->current())
            ->whereHas('subjectGradeLevel.subject', fn ($q) => $q->where('status', 'ACTIVE'))
            ->with(['subjectGradeLevel.subject', 'subjectGradeLevel.gradeLevel', 'section'])
            ->get()
            ->sortBy([
                ['subjectGradeLevel.subject.subject_name', 'asc'],
                ['subjectGradeLevel.gradeLevel.level_order', 'asc'],
                ['section.section_name', 'asc'],
            ])
            ->groupBy('subject_grade_level_id')
            ->map(fn ($group) => [
                'subject_grade_level_id' => $group->first()->subject_grade_level_id,
                'subject' => $group->first()->subjectGradeLevel->subject->subject_name,
                'grade_level' => $group->first()->subjectGradeLevel->gradeLevel->name,
                'sections' => $group->map(fn ($l) => [
                    'section_id' => $l->section_id, 'section_name' => $l->section->section_name,
                ])->values(),
            ])
            ->values();

        return ['loads' => $loads];
    }

    public function store(Request $request)
    {
        [$data, $sections, $questions] = $this->validated($request, null);

        $quiz = DB::transaction(function () use ($request, $data, $sections, $questions) {
            $quiz = Quiz::create($data + [
                'teacher_id' => $request->user()->teacher->teacher_id,
                'school_year_id' => SchoolYear::currentId(),
                'status' => Quiz::DRAFT,
            ]);
            $quiz->sections()->sync($sections);
            $this->saveQuestions($quiz, $questions);

            return $quiz;
        });

        return response()->json(['quiz_id' => $quiz->quiz_id], 201);
    }

    public function update(Request $request, int $quiz)
    {
        $model = QuizAccess::findOrFail($request->user(), $quiz);
        $this->refuse($model->results_released_at, 'Results were released, so this quiz can no longer be edited.');
        $this->refuse($model->school_year_id !== SchoolYear::currentId(), 'This quiz belongs to a past school year.');

        [$data, $sections, $questions] = $this->validated($request, $model);

        $status = DB::transaction(function () use ($model, $data, $sections, $questions) {
            $locked = Quiz::lockForUpdate()->findOrFail($model->quiz_id);
            $started = $locked->attempts()->exists();

            if ($started) {
                $same = (int) $data['subject_grade_level_id'] === $locked->subject_grade_level_id
                    && (int) $data['trimester_id'] === $locked->trimester_id
                    && $data['component'] === $locked->component;
                $this->refuse(! $same, 'A student has started: subject, trimester and component cannot change.');
                $this->refuse($locked->attempts()->whereNotIn('section_id', $sections)->exists(),
                    'A section whose students have started cannot be removed.');
                $this->refuse($this->signature($questions) !== $this->signature($this->currentQuestions($locked)),
                    'Questions cannot change once a student has started.');
            }

            $status = match ($locked->status) {
                // Anything the Head Teacher already approved goes back to them.
                Quiz::APPROVED, Quiz::PUBLISHED, Quiz::CLOSED => Quiz::FOR_REVIEW,
                Quiz::REJECTED => Quiz::DRAFT,
                default => $locked->status,
            };

            $locked->update($data + ['status' => $status, 'revision' => $locked->revision + 1]);
            $locked->sections()->sync($sections);
            if (! $started) {
                $this->saveQuestions($locked, $questions);
            }
            if ($status === Quiz::FOR_REVIEW) {
                $this->assertReady($locked);
            }

            return $status;
        });

        return ['quiz_id' => $model->quiz_id, 'status' => $status];
    }

    /** Soft delete. Released quizzes stay because the grading system uses their scores. */
    public function destroy(Request $request, int $quiz)
    {
        $model = QuizAccess::findOrFail($request->user(), $quiz);
        $this->refuse($model->results_released_at, 'Results were released, so this quiz cannot be deleted.');
        $model->delete();

        return response()->noContent();
    }

    public function submit(Request $request, int $quiz)
    {
        $model = QuizAccess::findOrFail($request->user(), $quiz);
        $this->refuse(! in_array($model->status, [Quiz::DRAFT, Quiz::REVISION_REQUESTED], true),
            'Only a draft or a quiz sent back for revision can be submitted.');
        $this->assertReady($model);
        $model->update(['status' => Quiz::FOR_REVIEW]);

        return ['status' => $model->status];
    }

    public function publish(Request $request, int $quiz)
    {
        $model = QuizAccess::findOrFail($request->user(), $quiz);
        $this->refuse($model->status !== Quiz::APPROVED, 'Only an approved quiz can be published.');
        $this->assertReady($model);
        $model->update(['status' => Quiz::PUBLISHED]);

        return ['status' => $model->status];
    }

    private function refuse(mixed $condition, string $message): void
    {
        if ($condition) {
            throw ValidationException::withMessages(['quiz' => $message]);
        }
    }

    /** What a quiz needs before anyone else looks at it. */
    private function assertReady(Quiz $quiz): void
    {
        $this->refuse(! $quiz->questions()->exists(), 'Add at least one question first.');
        $this->refuse(! $quiz->sections()->exists(), 'Pick at least one section first.');
        $this->refuse($quiz->closes_at->isPast(), 'The closing time has passed. Change the schedule first.');
    }

    private function validated(Request $request, ?Quiz $quiz): array
    {
        $teacher = $request->user()->teacher;
        $allowed = $teacher->activeSubjectGradeLevelIds();
        if ($quiz) {
            // Keeping the current class is allowed even after it was dropped.
            $allowed[] = $quiz->subject_grade_level_id;
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(['QUIZ', 'EXAM'])],
            'subject_grade_level_id' => ['required', 'integer', Rule::in($allowed)],
            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => ['integer', 'distinct'],
            'trimester_id' => ['required', 'integer', 'exists:trimesters,trimester_id'],
            'component' => ['required', Rule::in(Quiz::COMPONENTS)],
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'time_limit_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'show_answer_key' => ['required', 'boolean'],
            'questions' => ['present', 'array', 'max:200'],
            'questions.*.type' => ['required', Rule::in(['MULTIPLE_CHOICE', 'TRUE_FALSE', 'IDENTIFICATION', 'ESSAY'])],
            'questions.*.question_text' => ['required', 'string', 'max:5000'],
            'questions.*.points' => ['required', 'integer', 'min:1', 'max:100'],
            'questions.*.answer_text' => ['nullable', 'string', 'max:2000'],
            'questions.*.choices' => ['nullable', 'array', 'max:10'],
            'questions.*.choices.*.choice_text' => ['nullable', 'string', 'max:500'],
            'questions.*.choices.*.is_correct' => ['boolean'],
        ], [
            'subject_grade_level_id.in' => 'Add this subject and grade level under My Subjects first.',
            'section_ids.required' => 'Pick at least one section.',
            'closes_at.after' => 'The closing time must be after the opening time.',
            'questions.*.question_text.required' => 'Write the question.',
        ]);

        // Only the sections this teacher handles for that subject and grade level.
        $own = $teacher->loads()->where('status', 'ACTIVE')
            ->where('subject_grade_level_id', $data['subject_grade_level_id'])
            ->whereIn('section_id', Section::current()->select('section_id'))
            ->pluck('section_id')->all();
        if ($quiz && (int) $data['subject_grade_level_id'] === $quiz->subject_grade_level_id) {
            $own = [...$own, ...$quiz->sections()->pluck('sections.section_id')->all()];
        }
        $sections = array_map('intval', $data['section_ids']);
        $this->refuse(array_diff($sections, $own), 'Pick only sections you handle for this subject.');

        $questions = [];
        foreach ($data['questions'] as $i => $q) {
            $questions[] = $this->question($q, $i + 1);
        }

        foreach (['opens_at', 'closes_at'] as $key) {
            $data[$key] = Carbon::parse($data[$key])->utc();
        }
        $data['instructions'] ??= null;
        unset($data['section_ids'], $data['questions']);

        return [$data, $sections, $questions];
    }

    /** One clean question with its answer key, or a message naming the question number. */
    private function question(array $q, int $number): array
    {
        $choices = [];
        $answer = null;

        if ($q['type'] === 'MULTIPLE_CHOICE') {
            foreach ($q['choices'] ?? [] as $c) {
                $text = trim((string) ($c['choice_text'] ?? ''));
                $this->refuse($text === '', "Question $number: fill in every choice.");
                $choices[] = ['choice_text' => $text, 'is_correct' => (bool) ($c['is_correct'] ?? false)];
            }
            $this->refuse(count($choices) < 2, "Question $number: give at least two choices.");
            $this->refuse(count(array_filter($choices, fn ($c) => $c['is_correct'])) !== 1,
                "Question $number: mark exactly one correct choice.");
        } elseif ($q['type'] === 'TRUE_FALSE') {
            $this->refuse(! in_array($q['answer_text'] ?? null, ['True', 'False'], true),
                "Question $number: pick True or False as the answer.");
            $choices = array_map(fn ($t) => ['choice_text' => $t, 'is_correct' => $t === $q['answer_text']], ['True', 'False']);
        } elseif ($q['type'] === 'IDENTIFICATION') {
            $answer = implode("\n", array_filter(array_map('trim', explode("\n", (string) ($q['answer_text'] ?? ''))), 'strlen'));
            $this->refuse($answer === '', "Question $number: give the correct answer.");
        }

        return [
            'type' => $q['type'],
            'question_text' => trim($q['question_text']),
            'points' => (int) $q['points'],
            'answer_text' => $answer,
            'choices' => $choices,
        ];
    }

    private function saveQuestions(Quiz $quiz, array $questions): void
    {
        $quiz->questions()->get()->each->delete();

        foreach ($questions as $i => $q) {
            $question = $quiz->questions()->create(
                ['position' => $i + 1] + array_diff_key($q, ['choices' => true])
            );
            foreach ($q['choices'] as $j => $choice) {
                $question->choices()->create($choice + ['position' => $j + 1]);
            }
        }
    }

    private function currentQuestions(Quiz $quiz): array
    {
        return $quiz->questions()->with('choices')->get()->map(fn (QuizQuestion $q) => [
            'type' => $q->type,
            'question_text' => $q->question_text,
            'points' => $q->points,
            'answer_text' => $q->answer_text,
            'choices' => $q->choices->map(fn ($c) => ['choice_text' => $c->choice_text, 'is_correct' => $c->is_correct])->all(),
        ])->all();
    }

    private function signature(array $questions): string
    {
        return json_encode(array_map(fn ($q) => [
            $q['type'], str_replace("\r", '', $q['question_text']), $q['points'], $q['answer_text'],
            array_map(fn ($c) => [$c['choice_text'], $c['is_correct']], $q['choices']),
        ], $questions));
    }
}
