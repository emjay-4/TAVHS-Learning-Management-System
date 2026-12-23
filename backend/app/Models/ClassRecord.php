<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassRecord extends Model
{
    protected $table = 'class_records';

    protected $primaryKey = 'class_record_id';

    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime'];

    public function subjectGradeLevel()
    {
        return $this->belongsTo(SubjectGradeLevel::class, 'subject_grade_level_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function trimester()
    {
        return $this->belongsTo(Trimester::class, 'trimester_id');
    }

    public function teacher()
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_id');
    }

    public function items()
    {
        return $this->hasMany(GradeItem::class, 'class_record_id')->orderBy('item_id');
    }

    public function grades()
    {
        return $this->hasMany(TrimesterGrade::class, 'class_record_id');
    }

    public function weights(): ?GradeWeight
    {
        return GradeWeight::where([
            'teacher_id' => $this->teacher_id,
            'subject_grade_level_id' => $this->subject_grade_level_id,
            'school_year_id' => $this->school_year_id,
        ])->first();
    }
}
