<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trimester extends Model
{
    protected $table = 'trimesters';

    protected $primaryKey = 'trimester_id';

    protected $fillable = ['name', 'trimester_order'];
}
