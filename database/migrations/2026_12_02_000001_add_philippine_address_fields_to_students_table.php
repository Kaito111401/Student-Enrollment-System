<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('student_region')->nullable();
            $table->string('student_province')->nullable();
            $table->string('student_city')->nullable();
            $table->string('student_barangay')->nullable();
            $table->string('student_postal_code', 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'student_region',
                'student_province',
                'student_city',
                'student_barangay',
                'student_postal_code',
            ]);
        });
    }
};
