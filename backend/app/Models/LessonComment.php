<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonComment extends Model
{
    protected $table = 'lesson_comments';

    protected $primaryKey = 'comment_id';

    protected $fillable = ['lesson_id', 'user_id', 'message', 'status', 'resolved_at'];

    protected $casts = ['resolved_at' => 'datetime'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class, 'lesson_id')->withTrashed();
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
