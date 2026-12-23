<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The 12 SHARED tables of the TAVHS database (module learning, quiz, grading).
 * Do not change these without telling the other groups.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id('user_id');
            $t->string('email', 150)->unique();
            $t->string('password', 255);
            $t->string('role', 20);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('school_years', function (Blueprint $t) {
            $t->id('school_year_id');
            $t->string('name', 20)->unique();
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        Schema::create('grade_levels', function (Blueprint $t) {
            $t->id('grade_level_id');
            $t->string('name', 30)->unique();
            $t->integer('level_order')->unique();
            $t->timestamps();
        });

        Schema::create('sections', function (Blueprint $t) {
            $t->id('section_id');
            $t->foreignId('school_year_id')->constrained('school_years', 'school_year_id');
            $t->foreignId('grade_level_id')->constrained('grade_levels', 'grade_level_id');
            $t->string('section_name', 100);
            $t->timestamps();
            $t->unique(['school_year_id', 'grade_level_id', 'section_name']);
        });

        Schema::create('trimesters', function (Blueprint $t) {
            $t->id('trimester_id');
            $t->string('name', 30)->unique();
            $t->integer('trimester_order')->unique();
            $t->timestamps();
        });

        // created_by_subject_head_id gets its foreign key below (circular reference).
        Schema::create('subjects', function (Blueprint $t) {
            $t->id('subject_id');
            $t->string('subject_name', 100)->unique();
            $t->text('description')->nullable();
            $t->unsignedBigInteger('created_by_subject_head_id')->nullable();
            $t->string('status', 20)->default('ACTIVE');
            $t->timestamps();
        });

        Schema::create('subject_grade_levels', function (Blueprint $t) {
            $t->id('subject_grade_level_id');
            $t->foreignId('subject_id')->constrained('subjects', 'subject_id');
            $t->foreignId('grade_level_id')->constrained('grade_levels', 'grade_level_id');
            $t->timestamps();
            $t->unique(['subject_id', 'grade_level_id']);
        });

        Schema::create('student_profiles', function (Blueprint $t) {
            $t->id('student_id');
            $t->foreignId('user_id')->unique()->constrained('users', 'user_id');
            $t->string('lrn', 12)->unique();
            $t->string('first_name', 100);
            $t->string('middle_name', 100)->nullable();
            $t->string('last_name', 100);
            $t->foreignId('section_id')->constrained('sections', 'section_id');
            $t->timestamps();
        });

        Schema::create('teacher_profiles', function (Blueprint $t) {
            $t->id('teacher_id');
            $t->foreignId('user_id')->unique()->constrained('users', 'user_id');
            $t->string('first_name', 100);
            $t->string('middle_name', 100)->nullable();
            $t->string('last_name', 100);
            $t->timestamps();
        });

        Schema::create('subject_head_profiles', function (Blueprint $t) {
            $t->id('subject_head_id');
            $t->foreignId('user_id')->unique()->constrained('users', 'user_id');
            $t->string('first_name', 100);
            $t->string('middle_name', 100)->nullable();
            $t->string('last_name', 100);
            $t->foreignId('subject_id')->nullable()->unique()->constrained('subjects', 'subject_id');
            $t->timestamps();
        });

        Schema::create('principal_profiles', function (Blueprint $t) {
            $t->id('principal_id');
            $t->foreignId('user_id')->unique()->constrained('users', 'user_id');
            $t->string('first_name', 100);
            $t->string('middle_name', 100)->nullable();
            $t->string('last_name', 100);
            $t->timestamps();
        });

        Schema::table('subjects', function (Blueprint $t) {
            $t->foreign('created_by_subject_head_id')->references('subject_head_id')->on('subject_head_profiles');
        });

        Schema::create('teacher_subjects', function (Blueprint $t) {
            $t->id('teacher_subject_id');
            $t->foreignId('teacher_id')->constrained('teacher_profiles', 'teacher_id');
            $t->foreignId('subject_grade_level_id')->constrained('subject_grade_levels', 'subject_grade_level_id');
            $t->foreignId('section_id')->constrained('sections', 'section_id');
            $t->string('status', 20)->default('ACTIVE');
            $t->timestamps();
            $t->unique(['teacher_id', 'subject_grade_level_id', 'section_id'], 'teacher_subjects_load_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_subjects');
        Schema::table('subjects', fn (Blueprint $t) => $t->dropForeign(['created_by_subject_head_id']));
        foreach (['principal_profiles', 'subject_head_profiles', 'teacher_profiles', 'student_profiles',
            'subject_grade_levels', 'subjects', 'trimesters', 'sections', 'grade_levels', 'school_years', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
