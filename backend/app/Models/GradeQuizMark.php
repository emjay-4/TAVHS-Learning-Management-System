<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeQuizMark extends Model
{
    protected $table = 'grade_quiz_marks';

    protected $primaryKey = 'mark_id';

    protected $guarded = [];

    protected $casts = ['score' => 'float', 'excused' => 'boolean'];
}
