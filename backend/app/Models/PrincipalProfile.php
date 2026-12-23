<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrincipalProfile extends Model
{
    protected $table = 'principal_profiles';

    protected $primaryKey = 'principal_id';

    protected $fillable = ['user_id', 'first_name', 'middle_name', 'last_name'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function fullName(): string
    {
        return implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name]));
    }
}
