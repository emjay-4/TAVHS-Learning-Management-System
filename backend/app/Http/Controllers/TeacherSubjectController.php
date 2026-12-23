<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\SubjectGradeLevel;
use App\Models\TeacherSubject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherSubjectController extends Controller
{
    public function index(Request $request)
    {
        $loads = $request->user()->teacher->loads()
            ->where('status', 'ACTIVE')
            ->whereHas('section', fn ($q) => $q->current())
            ->with(['subjectGradeLevel.subject', 'subjectGradeLevel.gradeLevel', 'section'])
            ->get()
            ->sortBy([
                ['subjectGradeLevel.subject.subject_name', 'asc'],
                ['subjectGradeLevel.gradeLevel.level_order', 'asc'],
                ['section.section_name', 'asc'],
            ])
            ->values();

        return ['loads' => $loads->map(fn ($l) => [
            'teacher_subject_id' => $l->teacher_subject_id,
            'subject_grade_level_id' => $l->subject_grade_level_id,
            'subject' => $l->subjectGradeLevel->subject->subject_name,
            'grade_level' => $l->subjectGradeLevel->gradeLevel->name,
            'section' => $l->section->section_name,
        ])];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject_grade_level_id' => ['required', 'integer', 'exists:subject_grade_levels,subject_grade_level_id'],
            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => ['integer', 'distinct'],
        ], ['section_ids.required' => 'Pick at least one section.']);

        $sgl = SubjectGradeLevel::with('subject')->findOrFail($data['subject_grade_level_id']);
        if ($sgl->subject->status !== 'ACTIVE') {
            throw ValidationException::withMessages(['subject_grade_level_id' => 'This subject is not active.']);
        }

        $sections = Section::current()->where('grade_level_id', $sgl->grade_level_id)
            ->whereIn('section_id', $data['section_ids'])->get();
        if ($sections->count() !== count($data['section_ids'])) {
            throw ValidationException::withMessages(['section_ids' => 'Pick sections of that grade level.']);
        }

        $teacherId = $request->user()->teacher->teacher_id;

        DB::transaction(function () use ($sections, $sgl, $teacherId) {
            foreach ($sections as $section) {
                // One active teacher per subject, grade level and section.
                $taken = TeacherSubject::where('subject_grade_level_id', $sgl->subject_grade_level_id)
                    ->where('section_id', $section->section_id)
                    ->where('status', 'ACTIVE')
                    ->where('teacher_id', '!=', $teacherId)
                    ->lockForUpdate()->exists();

                if ($taken) {
                    throw ValidationException::withMessages([
                        'section_ids' => "Section {$section->section_name} already has a teacher for this subject.",
                    ]);
                }

                TeacherSubject::updateOrCreate(
                    [
                        'teacher_id' => $teacherId,
                        'subject_grade_level_id' => $sgl->subject_grade_level_id,
                        'section_id' => $section->section_id,
                    ],
                    ['status' => 'ACTIVE'],
                );
            }
        });

        return response()->json(['ok' => true], 201);
    }

    /** Dropping keeps the row (and the lessons) and marks it inactive. */
    public function destroy(Request $request, int $load)
    {
        $request->user()->teacher->loads()->findOrFail($load)->update(['status' => 'INACTIVE']);

        return response()->noContent();
    }
}
