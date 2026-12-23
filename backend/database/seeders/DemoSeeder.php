<?php

namespace Database\Seeders;

use App\Models\GradeLevel;
use App\Models\Lesson;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Trimester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Sample teacher, student and lessons for trying the system. Never use in production. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $teacherUser = User::firstOrCreate(
            ['email' => 'teacher@tavhs.test'],
            ['password' => 'Teachertavhs123', 'role' => User::TEACHER, 'is_active' => true],
        );
        $teacher = $teacherUser->teacher()->firstOrCreate([], ['first_name' => 'Demo', 'last_name' => 'Teacher']);

        $section = Section::findOrCreateByName(GradeLevel::where('level_order', 7)->value('grade_level_id'), 'A');

        $studentUser = User::firstOrCreate(
            ['email' => 'student@tavhs.test'],
            ['password' => 'Studenttavhs123', 'role' => User::STUDENT, 'is_active' => true],
        );
        $studentUser->student()->firstOrCreate([], [
            'lrn' => '100000000001', 'first_name' => 'Demo', 'last_name' => 'Student', 'section_id' => $section->section_id,
        ]);

        $trimester = Trimester::where('trimester_order', 1)->firstOrFail();
        $lessons = [
            'Mathematics' => ['Integers and Their Operations', 'Fractions and Decimals'],
            'Science' => ['The Scientific Method'],
        ];

        foreach ($lessons as $subjectName => $titles) {
            $sgl = Subject::where('subject_name', $subjectName)->firstOrFail()
                ->subjectGradeLevels()->where('grade_level_id', $section->grade_level_id)->firstOrFail();

            $teacher->loads()->firstOrCreate(
                ['subject_grade_level_id' => $sgl->subject_grade_level_id, 'section_id' => $section->section_id],
                ['status' => 'ACTIVE'],
            );

            foreach ($titles as $i => $title) {
                if (Lesson::withTrashed()->where('teacher_id', $teacher->teacher_id)->where('title', $title)->exists()) {
                    continue;
                }
                $pdf = $this->pdf($title);
                $path = 'lessons/demo-'.str()->slug($title).'.pdf';
                Storage::disk('local')->put($path, $pdf);

                Lesson::create([
                    'teacher_id' => $teacher->teacher_id,
                    'subject_grade_level_id' => $sgl->subject_grade_level_id,
                    'trimester_id' => $trimester->trimester_id,
                    'school_year_id' => SchoolYear::currentId(),
                    'module_number' => $i + 1,
                    'title' => $title,
                    'description' => "Sample module for trying the system: $title.",
                    'file_name' => str()->slug($title).'.pdf',
                    'file_path' => $path,
                    'file_size' => strlen($pdf),
                ]);
            }
        }

        $this->call(QuizDemoSeeder::class);
    }

    /** A tiny one-page PDF. */
    private function pdf(string $title): string
    {
        $text = "BT /F1 20 Tf 60 760 Td ($title) Tj 0 -30 Td /F1 12 Tf (Sample lesson file.) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($text)." >>\nstream\n$text\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($out);
            $out .= ($i + 1)." 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $out .= sprintf("%010d 00000 n \n", $offset);
        }

        return $out."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }
}
