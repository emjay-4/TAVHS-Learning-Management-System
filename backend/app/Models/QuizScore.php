<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizScore extends Model
{
    protected $table = 'quiz_scores';

    protected $primaryKey = 'score_id';

    public $timestamps = false;

    protected $fillable = ['quiz_id', 'student_id', 'section_id', 'subject_id', 'subject_grade_level_id', 'trimester_id', 'school_year_id', 'component', 'score', 'max_score', 'released_at'];

    protected $casts = ['score' => 'float', 'max_score' => 'float', 'released_at' => 'datetime'];
}
