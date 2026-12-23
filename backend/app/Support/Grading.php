<?php

namespace App\Support;

use App\Models\ClassRecord;
use App\Models\GradeQuizMark;
use App\Models\StudentProfile;
use App\Models\TrimesterGrade;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Builds a class record from released quizzes and typed scores, and computes the grades. */
class Grading
{
    public const COMPONENTS = ['WRITTEN_WORKS', 'PERFORMANCE_TASKS', 'TRIMESTRAL_ASSESSMENT'];

    /** Final grade from the initial grade, using the table in config/school.php. */
    public static function transmute(float $initial): int
    {
        // Whole hundredths, so 61.60 is not read as 61.5999.
        $value = (int) round($initial * 100);

        foreach (config('school.transmutation') as [$from, $grade, $step]) {
            if ($value >= $from * 100) {
                return min(100, $grade + intdiv($value - $from * 100, (int) round($step * 100)));
            }
        }

        return 60;
    }

    /**
     * The quizzes of this record whose results the quiz system has released, then the teacher's own items.
     *
     * @return Collection<int, array{key: string, source: string, id: int, component: string, title: string, max_score: float}>
     */
    public static function columns(ClassRecord $record): Collection
    {
        $quizzes = DB::table('quizzes')
            ->join('quiz_sections', 'quiz_sections.quiz_id', '=', 'quizzes.quiz_id')
            ->where('quiz_sections.section_id', $record->section_id)
            ->where('quizzes.subject_grade_level_id', $record->subject_grade_level_id)
            ->where('quizzes.trimester_id', $record->trimester_id)
            ->where('quizzes.school_year_id', $record->school_year_id)
            ->whereNotNull('quizzes.results_released_at')
            ->whereNull('quizzes.deleted_at')
            ->orderBy('quizzes.closes_at')->orderBy('quizzes.quiz_id')
            ->get(['quizzes.quiz_id', 'quizzes.title', 'quizzes.component']);

        $ids = $quizzes->pluck('quiz_id');
        $max = DB::table('quiz_scores')->whereIn('quiz_id', $ids)->groupBy('quiz_id')
            ->selectRaw('quiz_id, max(max_score) as total')->pluck('total', 'quiz_id');
        // A quiz nobody took has no score rows, so its total comes from the questions.
        $points = DB::table('quiz_questions')->whereIn('quiz_id', $ids)->groupBy('quiz_id')
            ->selectRaw('quiz_id, sum(points) as total')->pluck('total', 'quiz_id');

        return $quizzes->map(fn ($q) => [
            'key' => "quiz-{$q->quiz_id}", 'source' => 'quiz', 'id' => (int) $q->quiz_id,
            'component' => $q->component, 'title' => $q->title,
            'max_score' => (float) ($max[$q->quiz_id] ?? $points[$q->quiz_id] ?? 0),
        ])->concat($record->items()->get()->map(fn ($i) => [
            'key' => "item-{$i->item_id}", 'source' => 'item', 'id' => (int) $i->item_id,
            'component' => $i->component, 'title' => $i->title, 'max_score' => $i->max_score,
        ]))->values();
    }

    /** The section's students, plus anyone who already has a published grade here. */
    public static function students(ClassRecord $record): Collection
    {
        return StudentProfile::query()
            ->where('section_id', $record->section_id)
            ->orWhereIn('student_id', $record->grades()->select('student_id'))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('student_id')
            ->get();
    }

    /** Everything the teacher sees: columns, and each student's scores and computed grade. */
    public static function compute(ClassRecord $record): array
    {
        $columns = self::columns($record);
        $students = self::students($record);
        $weights = $record->weights();

        $quizScores = DB::table('quiz_scores')
            ->whereIn('quiz_id', $columns->where('source', 'quiz')->pluck('id'))
            ->get(['quiz_id', 'student_id', 'score'])
            ->keyBy(fn ($s) => "{$s->quiz_id}-{$s->student_id}");
        $marks = GradeQuizMark::where('class_record_id', $record->class_record_id)->get()
            ->keyBy(fn ($m) => "{$m->quiz_id}-{$m->student_id}");
        $itemScores = $record->items()->with('scores')->get()->flatMap->scores
            ->keyBy(fn ($s) => "{$s->item_id}-{$s->student_id}");

        $rows = $students->map(function (StudentProfile $student) use ($columns, $weights, $quizScores, $marks, $itemScores) {
            $cells = $columns->mapWithKeys(function (array $column) use ($student, $quizScores, $marks, $itemScores) {
                $key = "{$column['id']}-{$student->student_id}";

                if ($column['source'] === 'item') {
                    $typed = $itemScores->get($key);
                    $score = $typed?->score;
                    $excused = (bool) $typed?->excused;
                    $corrected = false;
                } else {
                    $mark = $marks->get($key);
                    $excused = (bool) $mark?->excused;
                    $corrected = $mark?->score !== null;
                    $score = $corrected ? $mark->score : $quizScores->get($key)?->score;
                }

                return [$column['key'] => [
                    'score' => $excused || $score === null ? null : (float) $score,
                    'excused' => $excused,
                    'missing' => ! $excused && $score === null,
                    'corrected' => $corrected,
                ]];
            });

            return [
                'student_id' => $student->student_id,
                'name' => "{$student->last_name}, {$student->first_name}",
                'cells' => $cells->all(),
            ] + self::grade($columns, $cells, $weights);
        })->values();

        return ['columns' => $columns, 'weights' => $weights, 'students' => $rows];
    }

    /** A grade exists only when nothing is missing and every component has work to count. */
    private static function grade(Collection $columns, Collection $cells, $weights): array
    {
        $components = [];
        $initial = 0;
        $complete = $weights !== null;

        foreach (self::COMPONENTS as $component) {
            $counted = $columns->where('component', $component)->reject(fn ($c) => $cells[$c['key']]['excused']);
            $missing = $counted->contains(fn ($c) => $cells[$c['key']]['missing']);
            $total = (float) $counted->sum(fn ($c) => $cells[$c['key']]['score'] ?? 0);
            $max = (float) $counted->sum('max_score');
            $weight = $weights?->{strtolower($component)};

            // A component weighted 0% does not need any work.
            $ready = ! $missing && ($max > 0 || $weight === 0);
            $percentage = $ready && $max > 0 ? round($total / $max * 100, 2) : null;
            $weighted = $ready && $weight !== null ? round(($percentage ?? 0) * $weight / 100, 2) : null;

            $components[$component] = compact('total', 'max', 'percentage', 'weight', 'weighted');
            $complete = $complete && $ready;
            $initial += $weighted ?? 0;
        }

        if (! $complete) {
            return ['components' => $components, 'initial_grade' => null, 'final_grade' => null, 'remark' => null];
        }

        $initial = round($initial, 2);
        $final = self::transmute($initial);

        return [
            'components' => $components,
            'initial_grade' => $initial,
            'final_grade' => $final,
            'remark' => $final >= config('school.passing_grade') ? 'Passed' : 'Failed',
        ];
    }

    /** What publishing would store for one computed row. */
    private static function snapshot(array $computed, array $row): array
    {
        return [
            'initial_grade' => $row['initial_grade'],
            'final_grade' => $row['final_grade'],
            'remark' => $row['remark'],
            'breakdown' => [
                'components' => $row['components'],
                'items' => $computed['columns']->map(fn ($c) => [
                    'component' => $c['component'],
                    'title' => $c['title'],
                    'max_score' => $c['max_score'],
                    'score' => $row['cells'][$c['key']]['score'],
                    'excused' => $row['cells'][$c['key']]['excused'],
                ])->values()->all(),
            ],
        ];
    }

    private static function differs(TrimesterGrade $grade, array $new): bool
    {
        // Loose comparison: the stored JSON reads 80.0 back as 80.
        return $grade->initial_grade != $new['initial_grade']
            || $grade->final_grade != $new['final_grade']
            || $grade->breakdown != $new['breakdown'];
    }

    /**
     * Copies the computed grades into the published ones and logs every change.
     * Students whose work is incomplete keep what was published before.
     */
    public static function store(ClassRecord $record, int $userId, string $reason): void
    {
        DB::transaction(function () use ($record, $userId, $reason) {
            $computed = self::compute($record);
            $published = $record->grades()->lockForUpdate()->get()->keyBy('student_id');

            foreach ($computed['students'] as $row) {
                if ($row['final_grade'] === null) {
                    continue;
                }
                $new = self::snapshot($computed, $row);
                $old = $published->get($row['student_id']);

                if (! $old) {
                    $record->grades()->create(['student_id' => $row['student_id']] + $new);
                } elseif (self::differs($old, $new)) {
                    DB::table('grade_changes')->insert([
                        'class_record_id' => $record->class_record_id,
                        'student_id' => $row['student_id'],
                        'user_id' => $userId,
                        'old_initial' => $old->initial_grade,
                        'new_initial' => $new['initial_grade'],
                        'old_final' => $old->final_grade,
                        'new_final' => $new['final_grade'],
                        'reason' => mb_substr($reason, 0, 255),
                        'changed_at' => now(),
                    ]);
                    $old->update($new);
                }
            }
        });
    }

    /** How many students' published grades no longer match the record (for example after a new quiz). */
    public static function outdated(ClassRecord $record, array $computed): int
    {
        if (! $record->published_at) {
            return 0;
        }
        $published = $record->grades()->get()->keyBy('student_id');

        return $computed['students']->filter(function (array $row) use ($computed, $published) {
            $old = $published->get($row['student_id']);
            if ($row['final_grade'] === null) {
                return true;
            }

            return ! $old || self::differs($old, self::snapshot($computed, $row));
        })->count();
    }

    /** Why the grades cannot be published, or null when they can. */
    public static function blocker(array $computed): ?string
    {
        $weights = $computed['weights'];
        $missing = $computed['students']->sum(fn ($s) => collect($s['cells'])->where('missing', true)->count());
        $incomplete = $computed['students']->whereNull('final_grade')->count();

        return match (true) {
            ! $weights => 'Set the component weights first.',
            $weights->written_works + $weights->performance_tasks + $weights->trimestral_assessment !== 100 => 'The component weights must total 100%.',
            $computed['students']->isEmpty() => 'This section has no students yet.',
            $missing > 0 => "{$missing} missing score(s): type a score, give 0 or excuse.",
            $incomplete > 0 => 'Every weighted component needs at least one item that counts for each student.',
            default => null,
        };
    }
}
