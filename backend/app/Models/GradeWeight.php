<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeWeight extends Model
{
    protected $table = 'grade_weights';

    protected $primaryKey = 'weight_id';

    protected $guarded = [];
}
