<?php

namespace App\Http\Controllers;

use App\Models\SchoolYear;
use App\Models\TrimesterGrade;
use Illuminate\Http\Request;

/** Published grades only. Students see their own; the Principal views reports and changes nothing. */
class GradeController extends Controller
{
    private const WITH = [
        'classRecord.subjectGradeLevel.subject', 'classRecord.subjectGradeLevel.gradeLevel',
        'classRecord.section', 'classRecord.trimester', 'classRecord.teacher',
    ];

    public function mine(Request $request)
    {
        $grades = TrimesterGrade::where('student_id', $request->user()->student->student_id)
            ->with(self::WITH)->get()
            ->sortBy([
                ['classRecord.school_year_id', 'desc'],
                ['classRecord.trimester.trimester_order', 'asc'],
                ['classRecord.subjectGradeLevel.subject.subject_name', 'asc'],
            ])->values();
        $years = SchoolYear::pluck('name', 'school_year_id');

        return ['grades' => $grades->map(fn (TrimesterGrade $g) => $this->present($g) + [
            'school_year' => $years[$g->classRecord->school_year_id] ?? '',
            'breakdown' => $g->breakdown,
        ])];
    }

    public function report(Request $request)
    {
        $filters = $request->validate([
            'school_year_id' => ['nullable', 'integer'],
            'grade_level_id' => ['nullable', 'integer'],
            'section_id' => ['nullable', 'integer'],
            'subject_id' => ['nullable', 'integer'],
            'trimester_id' => ['nullable', 'integer'],
        ]);
        $year = $filters['school_year_id'] ?? SchoolYear::currentId();

        $grades = TrimesterGrade::with([...self::WITH, 'student'])
            ->whereHas('classRecord', function ($q) use ($filters, $year) {
                $q->where('school_year_id', $year);
                foreach (['section_id', 'trimester_id'] as $column) {
                    if (! empty($filters[$column])) {
                        $q->where($column, $filters[$column]);
                    }
                }
                if (! empty($filters['grade_level_id'])) {
                    $q->whereHas('subjectGradeLevel', fn ($s) => $s->where('grade_level_id', $filters['grade_level_id']));
                }
                if (! empty($filters['subject_id'])) {
                    $q->whereHas('subjectGradeLevel', fn ($s) => $s->where('subject_id', $filters['subject_id']));
                }
            })->get();

        $passing = config('school.passing_grade');
        $classes = $grades->groupBy('class_record_id')->map(function ($rows) use ($passing) {
            $first = $this->present($rows->first());

            return [
                'class_record_id' => $rows->first()->class_record_id,
                'subject' => $first['subject'],
                'grade_level' => $first['grade_level'],
                'section' => $first['section'],
                'trimester' => $first['trimester'],
                'teacher' => $first['teacher'],
                'average' => round($rows->avg('final_grade'), 2),
                'passed' => $rows->where('final_grade', '>=', $passing)->count(),
                'failed' => $rows->where('final_grade', '<', $passing)->count(),
                'students' => $rows->map(fn (TrimesterGrade $g) => [
                    'student_id' => $g->student_id,
                    'name' => "{$g->student->last_name}, {$g->student->first_name}",
                    'initial_grade' => $g->initial_grade,
                    'final_grade' => $g->final_grade,
                    'remark' => $g->remark,
                ])->sortBy('name')->values(),
            ];
        })->sortBy([['subject', 'asc'], ['grade_level', 'asc'], ['section', 'asc'], ['trimester', 'asc']])->values();

        return [
            'summary' => [
                'grades' => $grades->count(),
                'average' => $grades->isEmpty() ? null : round($grades->avg('final_grade'), 2),
                'passed' => $grades->where('final_grade', '>=', $passing)->count(),
                'failed' => $grades->where('final_grade', '<', $passing)->count(),
            ],
            'classes' => $classes,
        ];
    }

    private function present(TrimesterGrade $g): array
    {
        $record = $g->classRecord;

        return [
            'trimester_grade_id' => $g->trimester_grade_id,
            'subject' => $record->subjectGradeLevel->subject->subject_name,
            'grade_level' => $record->subjectGradeLevel->gradeLevel->name,
            'section' => $record->section->section_name,
            'trimester' => $record->trimester->name,
            'teacher' => $record->teacher->fullName(),
            'initial_grade' => $g->initial_grade,
            'final_grade' => $g->final_grade,
            'remark' => $g->remark,
            'updated_at' => $g->updated_at,
        ];
    }
}
