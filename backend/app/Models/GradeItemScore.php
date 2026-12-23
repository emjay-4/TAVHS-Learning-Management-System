<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeItemScore extends Model
{
    protected $table = 'grade_item_scores';

    protected $primaryKey = 'item_score_id';

    protected $guarded = [];

    protected $casts = ['score' => 'float', 'excused' => 'boolean'];
}
