<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('student_phone', 13)->nullable()->change();
            $table->string('student_guardian_phone', 13)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('student_phone', 11)->nullable()->change();
            $table->string('student_guardian_phone', 11)->nullable()->change();
        });
    }
};
