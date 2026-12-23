<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizComment extends Model
{
    protected $table = 'quiz_comments';

    protected $primaryKey = 'comment_id';

    protected $fillable = ['quiz_id', 'user_id', 'action', 'message'];

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
