<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    protected $table = 'student_profiles';

    protected $primaryKey = 'student_id';

    protected $fillable = ['user_id', 'first_name', 'middle_name', 'last_name', 'lrn', 'section_id'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function fullName(): string
    {
        return implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name]));
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }
}
