<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use Database\Seeders\CourseSeeder;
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
        $this->assertDatabaseCount('courses', 72);
        $this->assertDatabaseCount('users', 5);

        foreach ([
            'BSCS' => 'Bachelor of Science in Computer Science',
            'BSIS' => 'Bachelor of Science in Information Systems',
            'BSCRIM' => 'Bachelor of Science in Criminology',
            'BSPSYCH' => 'Bachelor of Science in Psychology',
            'BSTM' => 'Bachelor of Science in Tourism Management',
            'BSMLS' => 'Bachelor of Science in Medical Laboratory Science',
        ] as $courseCode => $courseName) {
            $this->assertDatabaseHas('courses', [
                'course_code' => $courseCode,
                'course_name' => $courseName,
                'year_level' => '1st Year',
                'section' => '1A',
                'school_year' => '2026-2027',
            ]);

            $this->assertSame(12, Course::query()->where('course_code', $courseCode)->count());

            foreach ([
                '1st Year' => ['1A', '1B', '1C'],
                '2nd Year' => ['2A', '2B', '2C'],
                '3rd Year' => ['3A', '3B', '3C'],
                '4th Year' => ['4A', '4B', '4C'],
            ] as $yearLevel => $sections) {
                $this->assertSame(
                    $sections,
                    Course::query()
                        ->where('course_code', $courseCode)
                        ->where('year_level', $yearLevel)
                        ->orderBy('section')
                        ->pluck('section')
                        ->all(),
                );
            }
        }

        $this->seed(CourseSeeder::class);
        $this->assertDatabaseCount('courses', 72);
    }
}
