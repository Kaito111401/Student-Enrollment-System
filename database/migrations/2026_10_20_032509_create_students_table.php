<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class, 'user_id')->constrained('users')->onDelete('cascade');
            $table->string('student_firstname');
            $table->string('student_lastname');
            $table->string('student_middlename')->nullable();
            $table->string('student_email')->unique();
            $table->string('student_phone', 13)->nullable();
            $table->string('student_address');
            $table->string('student_gender');
            $table->date('student_birthdate');
            // $table->string('student_place_of_birth');
            $table->string('student_nationality', 2);
            $table->string('student_second_nationality', 2)->nullable();
            $table->string('student_religion')->nullable();
            $table->string('student_guardian_name');
            $table->string('student_guardian_phone', 13)->nullable();
            $table->string('student_guardian_address');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
