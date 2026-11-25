<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_and_course_factories_create_valid_records(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $this->assertNotNull($student->user);
        $this->assertNotEmpty($student->student_email);
        $this->assertMatchesRegularExpression('/^\+639[0-9]{9}$/', $student->student_phone);
        $this->assertMatchesRegularExpression('/^\+639[0-9]{9}$/', $student->student_guardian_phone);
        $this->assertNotEmpty($course->course_code);
        $this->assertGreaterThan(0, $course->units);
    }

    public function test_database_seeder_creates_students_courses_and_associated_users(): void
    {
        $this->seed();

        $this->assertDatabaseCount('students', 5);
        $this->assertDatabaseCount('courses', 5);
        $this->assertDatabaseCount('users', 5);
    }
}
