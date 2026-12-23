<?php

namespace Database\Seeders;

use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\SubjectGradeLevel;
use App\Models\Trimester;
use Illuminate\Database\Seeder;

class SchoolSetupSeeder extends Seeder
{
    public function run(): void
    {
        SchoolYear::firstOrCreate(['name' => '2026-2027'], ['is_active' => true]);

        $grades = collect([7, 8, 9, 10, 11, 12])->map(
            fn ($n) => GradeLevel::firstOrCreate(['name' => "Grade $n"], ['level_order' => $n])
        );

        // Sections are not seeded: students create them when they register.

        foreach (['1st', '2nd', '3rd'] as $i => $name) {
            Trimester::firstOrCreate(['name' => "$name Trimester"], ['trimester_order' => $i + 1]);
        }

        $subjects = [
            'Araling Panlipunan' => 'History, geography, economics and citizenship.',
            'English' => 'Language, literature and communication.',
            'Filipino' => 'Wika at panitikan.',
            'MAPEH' => 'Music, Arts, Physical Education and Health.',
            'Mathematics' => 'Numbers, algebra, geometry and statistics.',
            'Science' => 'Life, physical and earth sciences.',
            'Technology and Livelihood Education' => 'Agricultural and vocational skills.',
            'Values Education' => 'Character and values formation.',
        ];

        foreach ($subjects as $name => $description) {
            $subject = Subject::firstOrCreate(['subject_name' => $name], ['description' => $description, 'status' => 'ACTIVE']);
            foreach ($grades as $grade) {
                SubjectGradeLevel::firstOrCreate([
                    'subject_id' => $subject->subject_id,
                    'grade_level_id' => $grade->grade_level_id,
                ]);
            }
        }
    }
}
