<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The quiz system's own tables. The shared tables are only referenced, never changed. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $t) {
            $t->id('quiz_id');
            $t->foreignId('teacher_id')->constrained('teacher_profiles', 'teacher_id');
            $t->foreignId('subject_grade_level_id')->constrained('subject_grade_levels', 'subject_grade_level_id');
            $t->foreignId('trimester_id')->constrained('trimesters', 'trimester_id');
            $t->foreignId('school_year_id')->constrained('school_years', 'school_year_id');
            $t->string('type', 10)->default('QUIZ');
            $t->string('component', 30);
            $t->string('title', 200);
            $t->text('instructions')->nullable();
            $t->unsignedInteger('time_limit_minutes');
            $t->unsignedInteger('max_attempts')->default(1);
            $t->dateTime('opens_at');
            $t->dateTime('closes_at');
            $t->boolean('show_answer_key')->default(false);
            $t->string('status', 20)->default('DRAFT');
            // Goes up on every edit, so a review never approves a version the Head Teacher did not see.
            $t->unsignedInteger('revision')->default(1);
            $t->dateTime('results_released_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['status', 'closes_at']);
        });

        Schema::create('quiz_sections', function (Blueprint $t) {
            $t->id('quiz_section_id');
            $t->foreignId('quiz_id')->constrained('quizzes', 'quiz_id')->cascadeOnDelete();
            $t->foreignId('section_id')->constrained('sections', 'section_id');
            $t->unique(['quiz_id', 'section_id']);
        });

        Schema::create('quiz_questions', function (Blueprint $t) {
            $t->id('question_id');
            $t->foreignId('quiz_id')->constrained('quizzes', 'quiz_id')->cascadeOnDelete();
            $t->string('type', 20);
            $t->text('question_text');
            $t->unsignedInteger('points');
            $t->unsignedInteger('position');
            // Identification only: accepted answers, one per line.
            $t->text('answer_text')->nullable();
        });

        Schema::create('quiz_choices', function (Blueprint $t) {
            $t->id('choice_id');
            $t->foreignId('question_id')->constrained('quiz_questions', 'question_id')->cascadeOnDelete();
            $t->string('choice_text', 500);
            $t->boolean('is_correct')->default(false);
            $t->unsignedInteger('position');
        });

        Schema::create('quiz_attempts', function (Blueprint $t) {
            $t->id('attempt_id');
            $t->foreignId('quiz_id')->constrained('quizzes', 'quiz_id');
            $t->foreignId('student_id')->constrained('student_profiles', 'student_id');
            // The student's section when they took it (students change section each year).
            $t->foreignId('section_id')->constrained('sections', 'section_id');
            $t->unsignedInteger('attempt_number');
            $t->dateTime('started_at');
            $t->dateTime('deadline_at');
            $t->dateTime('submitted_at')->nullable();
            $t->boolean('auto_submitted')->default(false);
            // Stays empty until every answer has points.
            $t->decimal('score', 7, 2)->nullable();
            $t->timestamps();
            $t->unique(['quiz_id', 'student_id', 'attempt_number']);
            $t->index(['submitted_at', 'deadline_at']);
        });

        Schema::create('quiz_answers', function (Blueprint $t) {
            $t->id('answer_id');
            $t->foreignId('attempt_id')->constrained('quiz_attempts', 'attempt_id')->cascadeOnDelete();
            $t->foreignId('question_id')->constrained('quiz_questions', 'question_id');
            $t->foreignId('choice_id')->nullable()->constrained('quiz_choices', 'choice_id');
            $t->text('answer_text')->nullable();
            $t->decimal('points', 7, 2)->nullable();
            $t->unique(['attempt_id', 'question_id']);
        });

        // Review decisions and Principal comments, read by the teacher.
        Schema::create('quiz_comments', function (Blueprint $t) {
            $t->id('comment_id');
            $t->foreignId('quiz_id')->constrained('quizzes', 'quiz_id')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users', 'user_id');
            $t->string('action', 20)->default('COMMENT');
            $t->text('message')->nullable();
            $t->timestamps();
        });

        // Released scores only. This is the table the grading system reads.
        Schema::create('quiz_scores', function (Blueprint $t) {
            $t->id('score_id');
            $t->foreignId('quiz_id')->constrained('quizzes', 'quiz_id');
            $t->foreignId('student_id')->constrained('student_profiles', 'student_id');
            $t->foreignId('section_id')->constrained('sections', 'section_id');
            $t->foreignId('subject_id')->constrained('subjects', 'subject_id');
            $t->foreignId('subject_grade_level_id')->constrained('subject_grade_levels', 'subject_grade_level_id');
            $t->foreignId('trimester_id')->constrained('trimesters', 'trimester_id');
            $t->foreignId('school_year_id')->constrained('school_years', 'school_year_id');
            $t->string('component', 30);
            $t->decimal('score', 7, 2);
            $t->decimal('max_score', 7, 2);
            $t->dateTime('released_at');
            $t->unique(['quiz_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (['quiz_scores', 'quiz_comments', 'quiz_answers', 'quiz_attempts', 'quiz_choices',
            'quiz_questions', 'quiz_sections', 'quizzes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
