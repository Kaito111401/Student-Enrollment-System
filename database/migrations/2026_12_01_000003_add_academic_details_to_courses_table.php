<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique('courses_course_code_unique');
            $table->string('year_level')->nullable();
            $table->string('section', 8)->nullable();
            $table->string('semester', 20)->nullable();
            $table->string('school_year', 9)->nullable();
            $table->unique(
                ['course_code', 'year_level', 'school_year', 'semester', 'section'],
                'courses_academic_offering_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique('courses_academic_offering_unique');
            $table->dropColumn(['year_level', 'section', 'semester', 'school_year']);
            $table->unique('course_code');
        });
    }
};
