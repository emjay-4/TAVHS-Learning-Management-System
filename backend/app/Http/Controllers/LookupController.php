<?php

namespace App\Http\Controllers;

use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\SubjectGradeLevel;
use App\Models\Trimester;

class LookupController extends Controller
{
    /** Public: the registration form needs grade levels and sections. */
    public function registration()
    {
        return [
            'grade_levels' => GradeLevel::orderBy('level_order')->get(['grade_level_id', 'name']),
            'sections' => Section::current()->orderBy('section_name')->get(['section_id', 'grade_level_id', 'section_name']),
        ];
    }

    public function all()
    {
        return $this->registration() + [
            'school_years' => SchoolYear::orderByDesc('name')->get(['school_year_id', 'name']),
            'trimesters' => Trimester::orderBy('trimester_order')->get(['trimester_id', 'name']),
            'subject_grade_levels' => SubjectGradeLevel::with('subject', 'gradeLevel')
                ->whereHas('subject', fn ($q) => $q->where('status', 'ACTIVE'))
                ->get()
                ->sortBy([['subject.subject_name', 'asc'], ['gradeLevel.level_order', 'asc']])
                ->values()
                ->map(fn ($s) => [
                    'subject_grade_level_id' => $s->subject_grade_level_id,
                    'subject_id' => $s->subject_id,
                    'subject' => $s->subject->subject_name,
                    'grade_level_id' => $s->grade_level_id,
                    'grade_level' => $s->gradeLevel->name,
                ]),
        ];
    }
}
