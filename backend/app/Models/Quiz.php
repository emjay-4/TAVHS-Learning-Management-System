<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quiz extends Model
{
    use SoftDeletes;

    public const DRAFT = 'DRAFT';

    public const FOR_REVIEW = 'FOR_REVIEW';

    public const REVISION_REQUESTED = 'REVISION_REQUESTED';

    public const REJECTED = 'REJECTED';

    public const APPROVED = 'APPROVED';

    public const PUBLISHED = 'PUBLISHED';

    public const CLOSED = 'CLOSED';

    public const STATUSES = [self::DRAFT, self::FOR_REVIEW, self::REVISION_REQUESTED, self::REJECTED, self::APPROVED, self::PUBLISHED, self::CLOSED];

    public const COMPONENTS = ['WRITTEN_WORKS', 'TRIMESTRAL_ASSESSMENT'];

    protected $table = 'quizzes';

    protected $primaryKey = 'quiz_id';

    protected $fillable = [
        'teacher_id', 'subject_grade_level_id', 'trimester_id', 'school_year_id', 'type', 'component', 'title',
        'instructions', 'time_limit_minutes', 'max_attempts', 'opens_at', 'closes_at', 'show_answer_key',
        'status', 'revision', 'results_released_at',
    ];

    protected $casts = [
        'opens_at' => 'datetime',
        'closes_at' => 'datetime',
        'results_released_at' => 'datetime',
        'show_answer_key' => 'boolean',
    ];

    public function teacher()
    {
        return $this->belongsTo(TeacherProfile::class, 'teacher_id');
    }

    public function subjectGradeLevel()
    {
        return $this->belongsTo(SubjectGradeLevel::class, 'subject_grade_level_id');
    }

    public function trimester()
    {
        return $this->belongsTo(Trimester::class, 'trimester_id');
    }

    public function sections()
    {
        return $this->belongsToMany(Section::class, 'quiz_sections', 'quiz_id', 'section_id');
    }

    public function questions()
    {
        return $this->hasMany(QuizQuestion::class, 'quiz_id')->orderBy('position');
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class, 'quiz_id');
    }

    public function comments()
    {
        return $this->hasMany(QuizComment::class, 'quiz_id')->latest()->orderByDesc('comment_id');
    }

    public function totalPoints(): int
    {
        return (int) $this->questions->sum('points');
    }
}
