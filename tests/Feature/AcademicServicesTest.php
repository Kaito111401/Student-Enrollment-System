<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Services\Admin\CourseService as AdminCourseService;
use App\Services\Admin\EnrollmentService as AdminEnrollmentService;
use App\Services\Admin\StudentService as AdminStudentService;
use App\Services\Student\CourseService as StudentCourseService;
use App\Services\Student\EnrollmentService as StudentEnrollmentService;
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

        $studentService = new AdminStudentService;
        $courseService = new AdminCourseService;
        $enrollmentService = new AdminEnrollmentService;
        $studentCourseService = new StudentCourseService;
        $studentEnrollmentService = new StudentEnrollmentService;

        $this->assertCount(1, $studentService->getAllStudents());
        $this->assertSame($student->id, $studentService->getStudentById($student->id)?->id);
        $this->assertCount(1, $studentCourseService->getCoursesForStudent($student->id));
        $this->assertCount(1, $studentService->getStudentsByProgram('Computer Science'));
        $this->assertCount(1, $studentService->getStudentsByDepartment('Computer Science'));
        $this->assertCount(1, $studentService->getActiveStudents());
        $this->assertSame($student->full_name, $studentService->getStudentEnrollmentStats($student->id)['student_name']);
        $this->assertSame(1, $studentService->getStudentEnrollmentStats($student->id)['course_count']);

        $this->assertCount(1, $courseService->getAllCourses());
        $this->assertSame($course->id, $courseService->getCourseById($course->id)?->id);
        $this->assertCount(1, $courseService->getStudentsInCourse($course->id));
        $this->assertCount(1, $studentCourseService->getAvailableCourses());
        $this->assertSame($course->course_name, $courseService->getCourseEnrollmentStats($course->id)['course_name']);
        $this->assertCount(1, $studentCourseService->getCoursesForStudent($student->id));
        $this->assertCount(1, $studentEnrollmentService->getEnrollmentsByStudentId($student->id));

        $this->assertSame([
            'total_enrollments' => 1,
            'approved_enrollments' => 1,
            'cancelled_enrollments' => 0,
            'pending_enrollments' => 0,
        ], $enrollmentService->getEnrollmentStatistics());
    }

    public function test_services_sanitize_text_fields_before_create_and_update(): void
    {
        $courseService = new AdminCourseService;
        $studentService = new AdminStudentService;
        $enrollmentService = new AdminEnrollmentService;

        $course = $courseService->createCourse([
            'course_code' => ' <b>CS-101</b> ',
            'course_name' => ' <i>Computer Science</i> ',
            'course_description' => ' <strong>Programming fundamentals</strong> ',
            'units' => 3,
        ]);

        $this->assertSame('CS-101', $course->course_code);
        $this->assertSame('Computer Science', $course->course_name);
        $this->assertSame('Programming fundamentals', $course->course_description);

        $course = $courseService->updateCourse($course->id, [
            'course_name' => ' <b>Software Engineering</b> ',
        ]);

        $this->assertSame('Software Engineering', $course?->course_name);

        $student = $studentService->createStudent([
            'user_id' => User::factory()->create()->id,
            'student_firstname' => ' <b>Alex</b> ',
            'student_lastname' => ' <i>Rivera</i> ',
            'student_email' => ' <span>alex.service@example.com</span> ',
            'student_phone' => ' <span>+639123456789</span> ',
            'student_address' => ' <b>10 Main Street</b> ',
            'student_gender' => 'Female',
            'student_birthdate' => '2005-03-15',
            'student_nationality' => 'Filipino',
            'student_guardian_name' => 'Jordan Rivera',
            'student_guardian_address' => '10 Main Street',
            'student_program' => ' <i>Computer Science</i> ',
            'student_year' => '2nd Year',
        ]);

        $this->assertSame('Alex', $student->student_firstname);
        $this->assertSame('Rivera', $student->student_lastname);
        $this->assertSame('alex.service@example.com', $student->student_email);
        $this->assertSame('+639123456789', $student->student_phone);
        $this->assertSame('Computer Science', $student->student_program);

        $student = $studentService->updateStudent($student->id, [
            'student_firstname' => ' <b>Sam</b> ',
        ]);

        $this->assertSame('Sam', $student?->student_firstname);

        $enrollment = $enrollmentService->createEnrollment([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'enrollment_status' => ' <b>Pending</b> ',
        ]);

        $this->assertSame('Pending', $enrollment->enrollment_status);

        $enrollment = $enrollmentService->updateEnrollment($enrollment->id, [
            'enrollment_status' => ' <strong>Approved</strong> ',
        ]);

        $this->assertSame('Approved', $enrollment?->enrollment_status);
    }
}
