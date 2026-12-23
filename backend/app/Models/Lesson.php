<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lesson extends Model
{
    use SoftDeletes;

    protected $table = 'lessons';

    protected $primaryKey = 'lesson_id';

    protected $fillable = ['teacher_id', 'subject_grade_level_id', 'trimester_id', 'school_year_id', 'module_number', 'title', 'description', 'file_name', 'file_path', 'file_size'];

    protected $hidden = ['file_path'];

    public function teacher()
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_id');
    }

    public function subjectGradeLevel()
    {
        return $this->belongsTo(SubjectGradeLevel::class, 'subject_grade_level_id');
    }

    public function trimester()
    {
        return $this->belongsTo(Trimester::class, 'trimester_id');
    }

    public function schoolYear()
    {
        return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    public function comments()
    {
        return $this->hasMany(LessonComment::class, 'lesson_id');
    }
}
