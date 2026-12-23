<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    protected $table = 'quiz_questions';

    protected $primaryKey = 'question_id';

    public $timestamps = false;

    protected $fillable = ['quiz_id', 'type', 'question_text', 'points', 'position', 'answer_text'];

    public function choices()
    {
        return $this->hasMany(QuizChoice::class, 'question_id')->orderBy('position');
    }
}
