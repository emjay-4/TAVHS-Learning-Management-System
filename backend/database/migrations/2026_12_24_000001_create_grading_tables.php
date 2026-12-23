<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The grading system's own tables. Shared and quiz tables are only referenced, never changed. */
return new class extends Migration
{
    public function up(): void
    {
        // Set once per subject and grade level, reused by every class record of that teacher.
        Schema::create('grade_weights', function (Blueprint $t) {
            $t->id('weight_id');
            $t->foreignId('teacher_id')->constrained('teacher_profiles', 'teacher_id');
            $t->foreignId('subject_grade_level_id')->constrained('subject_grade_levels', 'subject_grade_level_id');
            $t->foreignId('school_year_id')->constrained('school_years', 'school_year_id');
            $t->unsignedInteger('written_works');
            $t->unsignedInteger('performance_tasks');
            $t->unsignedInteger('trimestral_assessment');
            $t->timestamps();
            $t->unique(['teacher_id', 'subject_grade_level_id', 'school_year_id'], 'grade_weights_unique');
        });

        // One subject, one section, one trimester. A section already belongs to one school year.
        Schema::create('class_records', function (Blueprint $t) {
            $t->id('class_record_id');
            $t->foreignId('teacher_id')->constrained('teacher_profiles', 'teacher_id');
            $t->foreignId('subject_grade_level_id')->constrained('subject_grade_levels', 'subject_grade_level_id');
            $t->foreignId('section_id')->constrained('sections', 'section_id');
            $t->foreignId('trimester_id')->constrained('trimesters', 'trimester_id');
            $t->foreignId('school_year_id')->constrained('school_years', 'school_year_id');
            $t->dateTime('published_at')->nullable();
            $t->timestamps();
            $t->unique(['subject_grade_level_id', 'section_id', 'trimester_id'], 'class_records_unique');
        });

        // Work done outside the system. Quizzes are not copied here.
        Schema::create('grade_items', function (Blueprint $t) {
            $t->id('item_id');
            $t->foreignId('class_record_id')->constrained('class_records', 'class_record_id');
            $t->string('component', 30);
            $t->string('title', 200);
            $t->decimal('max_score', 7, 2);
            $t->timestamps();
        });

        // No row (or no score and not excused) means the work is missing.
        Schema::create('grade_item_scores', function (Blueprint $t) {
            $t->id('item_score_id');
            $t->foreignId('item_id')->constrained('grade_items', 'item_id')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('student_profiles', 'student_id');
            $t->decimal('score', 7, 2)->nullable();
            $t->boolean('excused')->default(false);
            $t->timestamps();
            $t->unique(['item_id', 'student_id']);
        });

        // The teacher's correction or excuse for a quiz. quiz_scores itself is never written.
        Schema::create('grade_quiz_marks', function (Blueprint $t) {
            $t->id('mark_id');
            $t->foreignId('class_record_id')->constrained('class_records', 'class_record_id');
            $t->foreignId('quiz_id')->constrained('quizzes', 'quiz_id');
            $t->foreignId('student_id')->constrained('student_profiles', 'student_id');
            $t->decimal('score', 7, 2)->nullable();
            $t->boolean('excused')->default(false);
            $t->timestamps();
            $t->unique(['class_record_id', 'quiz_id', 'student_id'], 'grade_quiz_marks_unique');
        });

        // Published grades: what students and the Principal see.
        Schema::create('trimester_grades', function (Blueprint $t) {
            $t->id('trimester_grade_id');
            $t->foreignId('class_record_id')->constrained('class_records', 'class_record_id');
            $t->foreignId('student_id')->constrained('student_profiles', 'student_id');
            $t->decimal('initial_grade', 5, 2);
            $t->unsignedInteger('final_grade');
            $t->string('remark', 10);
            // Component scores, weights and item scores as they were when published.
            $t->longText('breakdown');
            $t->timestamps();
            $t->unique(['class_record_id', 'student_id']);
        });

        // Every change to a published grade: who and when.
        Schema::create('grade_changes', function (Blueprint $t) {
            $t->id('change_id');
            $t->foreignId('class_record_id')->constrained('class_records', 'class_record_id');
            $t->foreignId('student_id')->constrained('student_profiles', 'student_id');
            $t->foreignId('user_id')->constrained('users', 'user_id');
            $t->decimal('old_initial', 5, 2);
            $t->decimal('new_initial', 5, 2);
            $t->unsignedInteger('old_final');
            $t->unsignedInteger('new_final');
            $t->string('reason', 255);
            $t->dateTime('changed_at');
        });
    }

    public function down(): void
    {
        foreach (['grade_changes', 'trimester_grades', 'grade_quiz_marks', 'grade_item_scores',
            'grade_items', 'class_records', 'grade_weights'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
