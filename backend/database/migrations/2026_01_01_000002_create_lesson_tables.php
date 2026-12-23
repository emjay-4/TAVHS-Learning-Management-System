<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $t) {
            $t->id('lesson_id');
            $t->foreignId('teacher_id')->constrained('teacher_profiles', 'teacher_id');
            $t->foreignId('subject_grade_level_id')->constrained('subject_grade_levels', 'subject_grade_level_id');
            $t->foreignId('trimester_id')->constrained('trimesters', 'trimester_id');
            $t->integer('module_number')->nullable();
            $t->string('title', 200);
            $t->text('description')->nullable();
            $t->string('file_name', 255);
            $t->string('file_path', 500);
            $t->unsignedBigInteger('file_size');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('lesson_comments', function (Blueprint $t) {
            $t->id('comment_id');
            $t->foreignId('lesson_id')->constrained('lessons', 'lesson_id');
            $t->foreignId('user_id')->constrained('users', 'user_id');
            $t->text('message');
            $t->string('status', 20)->default('OPEN');
            $t->dateTime('resolved_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_comments');
        Schema::dropIfExists('lessons');
    }
};
