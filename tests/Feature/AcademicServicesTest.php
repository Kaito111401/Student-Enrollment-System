<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\CourseService;
use App\Services\EnrollmentService;
use App\Services\StudentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_academic_services_query_the_defined_relationships_and_statuses(): void
    {
        $student = Student::factory()->create([
            'student_program' => 'Computer Science',
        ]);
        $course = Course::factory()->create();

        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'enrollment_status' => 'Approved',
        ]);

        $studentService = new StudentService;
        $courseService = new CourseService;
        $enrollmentService = new EnrollmentService;

        $this->assertCount(1, $studentService->getAllStudents());
        $this->assertSame($student->id, $studentService->getStudentById($student->id)?->id);
        $this->assertCount(1, $studentService->getCoursesForStudent($student->id));
        $this->assertCount(1, $studentService->getStudentsByProgram('Computer Science'));
        $this->assertCount(1, $studentService->getStudentsByDepartment('Computer Science'));
        $this->assertCount(1, $studentService->getActiveStudents());
        $this->assertSame($student->full_name, $studentService->getStudentEnrollmentStats($student->id)['student_name']);
        $this->assertSame(1, $studentService->getStudentEnrollmentStats($student->id)['course_count']);

        $this->assertCount(1, $courseService->getAllCourses());
        $this->assertSame($course->id, $courseService->getCourseById($course->id)?->id);
        $this->assertCount(1, $courseService->getStudentsInCourse($course->id));
        $this->assertCount(1, $courseService->getAvailableCourses());
        $this->assertSame($course->course_name, $courseService->getCourseEnrollmentStats($course->id)['course_name']);
        $this->assertCount(1, $courseService->getCoursesForStudent($student->id));

        $this->assertSame([
            'total_enrollments' => 1,
            'approved_enrollments' => 1,
            'cancelled_enrollments' => 0,
            'pending_enrollments' => 0,
        ], $enrollmentService->getEnrollmentStatistics());
    }
}
