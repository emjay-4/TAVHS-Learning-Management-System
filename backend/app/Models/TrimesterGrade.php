<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrimesterGrade extends Model
{
    protected $table = 'trimester_grades';

    protected $primaryKey = 'trimester_grade_id';

    protected $guarded = [];

    protected $casts = ['initial_grade' => 'float', 'final_grade' => 'integer', 'breakdown' => 'array'];

    public function classRecord()
    {
        return $this->belongsTo(ClassRecord::class, 'class_record_id');
    }

    public function student()
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }
}
