<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('students', function (Blueprint $table) {
        $table->string('student_place_of_birth')->nullable();
        $table->string('student_second_nationality', 2)->nullable();
    });
}

public function down(): void
{
    Schema::table('students', function (Blueprint $table) {
        $table->dropColumn([
            'student_place_of_birth',
            'student_second_nationality',
        ]);
    });
}
};
