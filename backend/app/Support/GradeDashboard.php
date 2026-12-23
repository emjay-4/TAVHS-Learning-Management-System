<?php

namespace App\Support;

use App\Models\ClassRecord;
use App\Models\SchoolYear;
use App\Models\TrimesterGrade;
use App\Models\User;

/** Grades part of the dashboard. */
class GradeDashboard
{
    public function for(User $user): array
    {
        $year = SchoolYear::currentId();

        $tiles = match ($user->role) {
            User::STUDENT => $this->student($user->student->student_id),
            User::TEACHER => $this->teacher($user),
            default => [
                ['Published class records', ClassRecord::where('school_year_id', $year)->whereNotNull('published_at')->count(), '/reports'],
                ['Passed', $this->yearGrades($year)->where('final_grade', '>=', config('school.passing_grade'))->count(), '/reports'],
                ['Failed', $this->yearGrades($year)->where('final_grade', '<', config('school.passing_grade'))->count(), '/reports'],
            ],
        };

        return ['tiles' => array_map(fn ($t) => ['label' => $t[0], 'value' => $t[1], 'href' => $t[2]], $tiles)];
    }

    private function student(int $studentId): array
    {
        $grades = TrimesterGrade::where('student_id', $studentId)
            ->whereHas('classRecord', fn ($q) => $q->where('school_year_id', SchoolYear::currentId()));

        return [
            ['Published grades', (clone $grades)->count(), '/my-grades'],
            ['Passed', (clone $grades)->where('final_grade', '>=', config('school.passing_grade'))->count(), '/my-grades'],
            ['Failed', (clone $grades)->where('final_grade', '<', config('school.passing_grade'))->count(), '/my-grades'],
        ];
    }

    private function teacher(User $user): array
    {
        $loads = $user->teacher->loads()->where('status', 'ACTIVE')->whereHas('section', fn ($q) => $q->current())->get();
        $records = ClassRecord::where('teacher_id', $user->teacher->teacher_id)->where('school_year_id', SchoolYear::currentId());

        return [
            ['Classes', $loads->count(), '/class-records'],
            ['Open, not published', (clone $records)->whereNull('published_at')->count(), '/publish'],
            ['Published', (clone $records)->whereNotNull('published_at')->count(), '/publish'],
        ];
    }

    private function yearGrades(?int $year)
    {
        return TrimesterGrade::whereHas('classRecord', fn ($q) => $q->where('school_year_id', $year));
    }
}
