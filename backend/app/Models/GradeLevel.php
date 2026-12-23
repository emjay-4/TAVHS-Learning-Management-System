<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeLevel extends Model
{
    protected $table = 'grade_levels';

    protected $primaryKey = 'grade_level_id';

    protected $fillable = ['name', 'level_order'];
}
