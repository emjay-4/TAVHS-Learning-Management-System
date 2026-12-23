<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherSubject extends Model
{
    protected $table = 'teacher_subjects';

    protected $primaryKey = 'teacher_subject_id';

    protected $fillable = ['teacher_id', 'subject_grade_level_id', 'section_id', 'status'];

    public function subjectGradeLevel()
    {
        return $this->belongsTo(SubjectGradeLevel::class, 'subject_grade_level_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }
}
