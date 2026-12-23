<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolYear extends Model
{
    protected $table = 'school_years';

    protected $primaryKey = 'school_year_id';

    public static function currentId(): ?int
    {
        return static::where('is_active', true)->value('school_year_id');
    }

    protected $fillable = ['name', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
