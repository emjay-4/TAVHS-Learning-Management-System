<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const STUDENT = 'STUDENT';

    public const TEACHER = 'TEACHER';

    public const HEAD_TEACHER = 'HEAD_TEACHER';

    public const PRINCIPAL = 'PRINCIPAL';

    protected $primaryKey = 'user_id';

    protected $fillable = ['email', 'password', 'role', 'is_active'];

    protected $hidden = ['password'];

    /** The shared users table has no remember_token column. */
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function student()
    {
        return $this->hasOne(StudentProfile::class, 'user_id');
    }

    public function teacher()
    {
        return $this->hasOne(TeacherProfile::class, 'user_id');
    }

    public function subjectHead()
    {
        return $this->hasOne(SubjectHeadProfile::class, 'user_id');
    }

    public function principal()
    {
        return $this->hasOne(PrincipalProfile::class, 'user_id');
    }

    public function profile(): StudentProfile|TeacherProfile|SubjectHeadProfile|PrincipalProfile|null
    {
        return match ($this->role) {
            self::STUDENT => $this->student,
            self::TEACHER => $this->teacher,
            self::HEAD_TEACHER => $this->subjectHead,
            self::PRINCIPAL => $this->principal,
            default => null,
        };
    }
}
