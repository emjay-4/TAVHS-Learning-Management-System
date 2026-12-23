<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $table = 'sections';

    protected $primaryKey = 'section_id';

    protected $fillable = ['school_year_id', 'grade_level_id', 'section_name'];

    public function gradeLevel()
    {
        return $this->belongsTo(GradeLevel::class, 'grade_level_id');
    }

    /**
     * The section of this name in the active school year, created if no one has typed it yet.
     * Capitals and extra spaces do not make a new section.
     */
    public static function findOrCreateByName(int $gradeLevelId, string $name): self
    {
        $where = [
            'school_year_id' => SchoolYear::where('is_active', true)->value('school_year_id'),
            'grade_level_id' => $gradeLevelId,
        ];

        return static::where($where)->whereRaw('lower(section_name) = ?', [mb_strtolower($name)])->first()
            ?? static::createOrFirst($where + ['section_name' => $name]);
    }

    /** "  section   Rizal " becomes "Rizal". */
    public static function cleanName(?string $name): string
    {
        return preg_replace(['/\s+/u', '/^section /iu'], [' ', ''], trim((string) $name));
    }

    /** Validation rules for a section typed by a student. */
    public static function nameRules(): array
    {
        return ['string', 'max:50', 'regex:/^[\pL\pM\pN .\'-]+$/u'];
    }

    /** Sections of the active school year. */
    public function scopeCurrent($query)
    {
        return $query->whereIn('school_year_id', SchoolYear::where('is_active', true)->select('school_year_id'));
    }
}
