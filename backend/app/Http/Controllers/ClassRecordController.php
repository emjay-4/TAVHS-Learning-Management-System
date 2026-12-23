<?php

namespace App\Http\Controllers;

use App\Models\ClassRecord;
use App\Models\GradeItem;
use App\Models\GradeItemScore;
use App\Models\GradeQuizMark;
use App\Models\GradeWeight;
use App\Models\SchoolYear;
use App\Models\TeacherSubject;
use App\Models\Trimester;
use App\Support\Grading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Teacher only. Every record is reached through the teacher's own active class. */
class ClassRecordController extends Controller
{
    /** The teacher's classes and the state of each trimester's record. */
    public function index(Request $request)
    {
        $loads = $this->loads($request)->with(['subjectGradeLevel.subject', 'subjectGradeLevel.gradeLevel', 'section'])->get()
            ->sortBy([
                ['subjectGradeLevel.subject.subject_name', 'asc'],
                ['subjectGradeLevel.gradeLevel.level_order', 'asc'],
                ['section.section_name', 'asc'],
            ])->values();
        $records = ClassRecord::whereIn('section_id', $loads->pluck('section_id'))->withCount('grades')->get()
            ->keyBy(fn ($r) => "{$r->subject_grade_level_id}-{$r->section_id}-{$r->trimester_id}");
        $trimesters = Trimester::orderBy('trimester_order')->get();

        return [
            'classes' => $loads->map(fn (TeacherSubject $l) => [
                'teacher_subject_id' => $l->teacher_subject_id,
                'subject_grade_level_id' => $l->subject_grade_level_id,
                'subject' => $l->subjectGradeLevel->subject->subject_name,
                'grade_level' => $l->subjectGradeLevel->gradeLevel->name,
                'section' => $l->section->section_name,
                'trimesters' => $trimesters->map(function (Trimester $t) use ($records, $l) {
                    $record = $records->get("{$l->subject_grade_level_id}-{$l->section_id}-{$t->trimester_id}");

                    return [
                        'trimester_id' => $t->trimester_id,
                        'name' => $t->name,
                        'class_record_id' => $record?->class_record_id,
                        'published_at' => $record?->published_at,
                        'published_grades' => $record->grades_count ?? 0,
                    ];
                }),
            ]),
        ];
    }

    /** Opens the record, creating it the first time. */
    public function open(Request $request)
    {
        $data = $request->validate([
            'teacher_subject_id' => ['required', 'integer'],
            'trimester_id' => ['required', 'integer', 'exists:trimesters,trimester_id'],
        ]);
        $load = $this->loads($request)->findOrFail($data['teacher_subject_id']);

        $record = ClassRecord::firstOrCreate(
            [
                'subject_grade_level_id' => $load->subject_grade_level_id,
                'section_id' => $load->section_id,
                'trimester_id' => $data['trimester_id'],
            ],
            ['teacher_id' => $load->teacher_id, 'school_year_id' => SchoolYear::currentId()],
        );
        $this->takeOver($record, $load->teacher_id);

        return ['class_record_id' => $record->class_record_id];
    }

    public function show(Request $request, int $record)
    {
        return $this->detail($this->find($request, $record));
    }

    public function weights(Request $request)
    {
        $teacherId = $request->user()->teacher->teacher_id;
        $saved = GradeWeight::where('teacher_id', $teacherId)->where('school_year_id', SchoolYear::currentId())
            ->get()->keyBy('subject_grade_level_id');

        $subjects = $this->loads($request)->with(['subjectGradeLevel.subject', 'subjectGradeLevel.gradeLevel'])->get()
            ->unique('subject_grade_level_id')
            ->sortBy([
                ['subjectGradeLevel.subject.subject_name', 'asc'],
                ['subjectGradeLevel.gradeLevel.level_order', 'asc'],
            ])->values();

        return ['subjects' => $subjects->map(function (TeacherSubject $l) use ($saved) {
            $w = $saved->get($l->subject_grade_level_id);

            return [
                'subject_grade_level_id' => $l->subject_grade_level_id,
                'subject' => $l->subjectGradeLevel->subject->subject_name,
                'grade_level' => $l->subjectGradeLevel->gradeLevel->name,
                'written_works' => $w?->written_works,
                'performance_tasks' => $w?->performance_tasks,
                'trimestral_assessment' => $w?->trimestral_assessment,
            ];
        })];
    }

    public function saveWeights(Request $request)
    {
        $percent = ['required', 'integer', 'min:0', 'max:100'];
        $data = $request->validate([
            'subject_grade_level_id' => ['required', 'integer'],
            'written_works' => $percent,
            'performance_tasks' => $percent,
            'trimestral_assessment' => $percent,
        ]);
        if ($data['written_works'] + $data['performance_tasks'] + $data['trimestral_assessment'] !== 100) {
            throw ValidationException::withMessages(['weights' => 'The three weights must add up to 100%.']);
        }

        $load = $this->loads($request)->where('subject_grade_level_id', $data['subject_grade_level_id'])->firstOrFail();
        $key = [
            'teacher_id' => $load->teacher_id,
            'subject_grade_level_id' => $load->subject_grade_level_id,
            'school_year_id' => SchoolYear::currentId(),
        ];

        DB::transaction(function () use ($request, $key, $data) {
            GradeWeight::updateOrCreate($key, collect($data)->except('subject_grade_level_id')->all());

            // New weights change published grades too, so those are updated and logged.
            ClassRecord::where($key)->whereNotNull('published_at')
                ->whereIn('section_id', $this->loads($request)->select('section_id'))->get()
                ->each(fn (ClassRecord $r) => Grading::store($r, $request->user()->user_id, 'Component weights changed'));
        });

        return response()->noContent();
    }

    public function addItem(Request $request, int $record)
    {
        $model = $this->find($request, $record);
        $data = $this->validateItem($request);
        $model->items()->create($data);

        return $this->changed($request, $model, "Added item: {$data['title']}");
    }

    public function updateItem(Request $request, int $record, int $item)
    {
        $model = $this->find($request, $record);
        $existing = $model->items()->findOrFail($item);
        $data = $this->validateItem($request);

        if ($existing->scores()->where('score', '>', $data['max_score'])->exists()) {
            throw ValidationException::withMessages(['max_score' => 'A typed score is higher than this.']);
        }
        $existing->update($data);

        return $this->changed($request, $model, "Edited item: {$data['title']}");
    }

    public function deleteItem(Request $request, int $record, int $item)
    {
        $model = $this->find($request, $record);
        $existing = $model->items()->findOrFail($item);
        $title = $existing->title;
        $existing->delete();

        return $this->changed($request, $model, "Removed item: {$title}");
    }

    /**
     * One student's score in one column. A score of null without "excused" clears it:
     * a typed item becomes missing, a quiz goes back to the released score.
     */
    public function saveScore(Request $request, int $record)
    {
        $model = $this->find($request, $record);
        $data = $request->validate([
            'key' => ['required', 'string'],
            'student_id' => ['required', 'integer'],
            'score' => ['nullable', 'numeric', 'min:0'],
            'excused' => ['required', 'boolean'],
        ]);

        $column = Grading::columns($model)->firstWhere('key', $data['key']);
        abort_unless($column && Grading::students($model)->contains('student_id', $data['student_id']), 404);
        if ($data['score'] !== null && $data['score'] > $column['max_score']) {
            throw ValidationException::withMessages(['score' => "The highest possible score is {$column['max_score']}."]);
        }

        $values = ['score' => $data['excused'] ? null : $data['score'], 'excused' => $data['excused']];

        if ($column['source'] === 'item') {
            GradeItemScore::updateOrCreate(['item_id' => $column['id'], 'student_id' => $data['student_id']], $values);
        } else {
            $key = ['class_record_id' => $model->class_record_id, 'quiz_id' => $column['id'], 'student_id' => $data['student_id']];
            if ($values['score'] === null && ! $values['excused']) {
                GradeQuizMark::where($key)->delete();
            } else {
                GradeQuizMark::updateOrCreate($key, $values);
            }
        }

        return $this->changed($request, $model, "Score changed: {$column['title']}");
    }

    public function publish(Request $request, int $record)
    {
        $model = $this->find($request, $record);

        DB::transaction(function () use ($request, $model) {
            $locked = ClassRecord::lockForUpdate()->findOrFail($model->class_record_id);
            if ($blocker = Grading::blocker(Grading::compute($locked))) {
                throw ValidationException::withMessages(['publish' => $blocker]);
            }
            Grading::store($locked, $request->user()->user_id, 'Published again');
            $locked->update(['published_at' => $locked->published_at ?? now()]);
        });

        return $this->detail($model->fresh());
    }

    /** After an edit, published grades follow the record right away. */
    private function changed(Request $request, ClassRecord $record, string $reason): array
    {
        if ($record->published_at) {
            Grading::store($record, $request->user()->user_id, $reason);
        }

        return $this->detail($record);
    }

    private function detail(ClassRecord $record): array
    {
        $record->load('subjectGradeLevel.subject', 'subjectGradeLevel.gradeLevel', 'section', 'trimester');
        $computed = Grading::compute($record);

        $changes = DB::table('grade_changes')
            ->join('student_profiles', 'student_profiles.student_id', '=', 'grade_changes.student_id')
            ->join('users', 'users.user_id', '=', 'grade_changes.user_id')
            ->where('class_record_id', $record->class_record_id)
            ->orderByDesc('change_id')->limit(50)
            ->get(['grade_changes.*', 'student_profiles.first_name', 'student_profiles.last_name', 'users.email']);

        return [
            'record' => [
                'class_record_id' => $record->class_record_id,
                'subject' => $record->subjectGradeLevel->subject->subject_name,
                'grade_level' => $record->subjectGradeLevel->gradeLevel->name,
                'section' => $record->section->section_name,
                'trimester' => $record->trimester->name,
                'published_at' => $record->published_at,
            ],
            'weights' => $computed['weights']?->only(['written_works', 'performance_tasks', 'trimestral_assessment']),
            'columns' => $computed['columns'],
            'students' => $computed['students'],
            'blocker' => Grading::blocker($computed),
            'outdated' => Grading::outdated($record, $computed),
            'changes' => $changes->map(fn ($c) => [
                'change_id' => $c->change_id,
                'student' => "{$c->last_name}, {$c->first_name}",
                'old_initial' => (float) $c->old_initial,
                'new_initial' => (float) $c->new_initial,
                'old_final' => (int) $c->old_final,
                'new_final' => (int) $c->new_final,
                'reason' => $c->reason,
                'changed_by' => $c->email,
                'changed_at' => \Illuminate\Support\Carbon::parse($c->changed_at),
            ]),
        ];
    }

    private function validateItem(Request $request): array
    {
        return $request->validate([
            'component' => ['required', Rule::in(Grading::COMPONENTS)],
            'title' => ['required', 'string', 'max:200'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:10000'],
        ]);
    }

    /** The teacher's active classes this school year. */
    private function loads(Request $request)
    {
        return $request->user()->teacher->loads()
            ->where('status', 'ACTIVE')
            ->whereHas('section', fn ($q) => $q->current());
    }

    private function find(Request $request, int $id): ClassRecord
    {
        $record = ClassRecord::findOrFail($id);
        $load = $this->loads($request)
            ->where('subject_grade_level_id', $record->subject_grade_level_id)
            ->where('section_id', $record->section_id)
            ->first();
        abort_unless($load, 403, 'This is not one of your classes.');
        $this->takeOver($record, $load->teacher_id);

        return $record;
    }

    /** A class handed to another teacher brings its weights along. */
    private function takeOver(ClassRecord $record, int $teacherId): void
    {
        if ((int) $record->teacher_id === $teacherId) {
            return;
        }
        $old = $record->weights();
        $record->update(['teacher_id' => $teacherId]);
        if ($old) {
            GradeWeight::firstOrCreate(
                ['teacher_id' => $teacherId, 'subject_grade_level_id' => $record->subject_grade_level_id, 'school_year_id' => $record->school_year_id],
                $old->only(['written_works', 'performance_tasks', 'trimestral_assessment']),
            );
        }
    }
}
