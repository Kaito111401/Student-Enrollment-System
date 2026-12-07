<?php

use App\Models\Course;
use App\Models\Student;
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
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Student::class, 'student_id')->nullable()->constrained(table: 'students', column: 'id')->onDelete('cascade');
            $table->foreignIdFor(Course::class, 'course_id')->nullable()->constrained(table: 'courses', column: 'id')->onDelete('cascade');
            $table->timestamp('enrollment_date');
            $table->enum('enrollment_status', ['Pending', 'Approved', 'Cancelled'])->default('Pending');
            $table->enum('year_level', ['1st Year', '2nd Year', '3rd Year', '4th Year'])->nullable();
            $table->string('document_1_path')->nullable();
            $table->string('document_2_path')->nullable();
            $table->string('document_3_path')->nullable();
            $table->string('picture_2x2_path')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
