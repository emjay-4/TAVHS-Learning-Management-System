<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizChoice extends Model
{
    protected $table = 'quiz_choices';

    protected $primaryKey = 'choice_id';

    public $timestamps = false;

    protected $fillable = ['question_id', 'choice_text', 'is_correct', 'position'];

    protected $casts = ['is_correct' => 'boolean'];
}
