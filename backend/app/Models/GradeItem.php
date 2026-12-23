<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeItem extends Model
{
    protected $table = 'grade_items';

    protected $primaryKey = 'item_id';

    protected $guarded = [];

    protected $casts = ['max_score' => 'float'];

    public function scores()
    {
        return $this->hasMany(GradeItemScore::class, 'item_id');
    }
}
