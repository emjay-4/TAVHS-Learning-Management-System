<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubjectHeadProfile extends Model
{
    protected $table = 'subject_head_profiles';

    protected $primaryKey = 'subject_head_id';

    protected $fillable = ['user_id', 'first_name', 'middle_name', 'last_name', 'subject_id'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function fullName(): string
    {
        return implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name]));
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
