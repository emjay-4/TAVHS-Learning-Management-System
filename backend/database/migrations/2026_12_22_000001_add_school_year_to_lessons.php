<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Trimesters repeat every year, so each lesson records which school year it belongs to. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $t) {
            $t->foreignId('school_year_id')->nullable()->after('trimester_id')
                ->constrained('school_years', 'school_year_id');
        });

        // Lessons that already exist belong to the current year.
        DB::table('lessons')->update([
            'school_year_id' => DB::table('school_years')->where('is_active', true)->value('school_year_id'),
        ]);
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $t) {
            $t->dropConstrainedForeignId('school_year_id');
        });
    }
};
