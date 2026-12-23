<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubjectGradeLevel extends Model
{
    protected $table = 'subject_grade_levels';

    protected $primaryKey = 'subject_grade_level_id';

    protected $fillable = ['subject_id', 'grade_level_id'];

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function gradeLevel()
    {
        return $this->belongsTo(GradeLevel::class, 'grade_level_id');
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class, 'subject_grade_level_id');
    }
}
