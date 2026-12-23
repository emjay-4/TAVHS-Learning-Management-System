<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAnswer extends Model
{
    protected $table = 'quiz_answers';

    protected $primaryKey = 'answer_id';

    public $timestamps = false;

    protected $fillable = ['attempt_id', 'question_id', 'choice_id', 'answer_text', 'points'];

    protected $casts = ['points' => 'float'];

    public function attempt()
    {
        return $this->belongsTo(QuizAttempt::class, 'attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(QuizQuestion::class, 'question_id');
    }
}
