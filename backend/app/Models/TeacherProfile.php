<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherProfile extends Model
{
    protected $table = 'teacher_profiles';

    protected $primaryKey = 'teacher_id';

    protected $fillable = ['user_id', 'first_name', 'middle_name', 'last_name'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function fullName(): string
    {
        return implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name]));
    }

    public function loads()
    {
        return $this->hasMany(TeacherSubject::class, 'teacher_id');
    }

    /** IDs of the subject + grade level pairs this teacher may post lessons to. */
    public function activeSubjectGradeLevelIds(): array
    {
        return $this->loads()->where('status', 'ACTIVE')
            // Sections belong to a school year, so last year's classes no longer count.
            ->whereHas('section', fn ($q) => $q->current())
            ->distinct()->pluck('subject_grade_level_id')->all();
    }
}
