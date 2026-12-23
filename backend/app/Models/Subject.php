<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $table = 'subjects';

    protected $primaryKey = 'subject_id';

    protected $fillable = ['subject_name', 'description', 'created_by_subject_head_id', 'status'];

    public function subjectGradeLevels()
    {
        return $this->hasMany(SubjectGradeLevel::class, 'subject_id');
    }

    public function head()
    {
        return $this->hasOne(SubjectHeadProfile::class, 'subject_id');
    }
}
