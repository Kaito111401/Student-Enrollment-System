<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Services\Admin\AdminService as AdminDashboardService;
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
        $student = Student::factory()->create();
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

    public function test_services_sanitize_text_fields_before_update(): void
    {
        $courseService = new AdminCourseService;
        $studentService = new AdminStudentService;
        $enrollmentService = new AdminEnrollmentService;

        $course = $courseService->createCourse([
            'course_code' => ' <b>CS-101</b> ',
            'course_name' => ' <i>Computer Science</i> ',
            'course_description' => ' <strong>Programming fundamentals</strong> ',
            'units' => 3,
            'year_level' => '1st Year',
            'school_year' => '2026-2027',
        ]);

        $this->assertSame('CS-101', $course->course_code);
        $this->assertSame('Computer Science', $course->course_name);
        $this->assertSame('Programming fundamentals', $course->course_description);

        $course = $courseService->updateCourse($course->id, [
            'course_name' => ' <b>Software Engineering</b> ',
        ]);

        $this->assertSame('Software Engineering', $course?->course_name);

        $student = Student::factory()->create();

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

    public function test_admin_services_reuse_scopes_for_status_and_course_queries(): void
    {
        $course = Course::factory()->create();
        $statuses = ['Approved', 'Pending', 'Cancelled'];

        foreach ($statuses as $status) {
            $student = Student::factory()->create();

            Enrollment::create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'enrollment_date' => now(),
                'enrollment_status' => $status,
            ]);
        }

        $enrollmentService = new AdminEnrollmentService;
        $studentService = new AdminStudentService;
        $courseService = new AdminCourseService;
        $dashboardService = new AdminDashboardService;

        $this->assertCount(1, $enrollmentService->paginateEnrollments(status: 'Approved'));
        $this->assertCount(1, $studentService->getActiveStudents());
        $this->assertCount(3, $courseService->getStudentsInCourse($course->id));
        $this->assertSame(3, $courseService->getCourseEnrollmentStats($course->id)['enrollment_count']);
        $this->assertSame([
            'total_enrollments' => 3,
            'approved_enrollments' => 1,
            'cancelled_enrollments' => 1,
            'pending_enrollments' => 1,
        ], $enrollmentService->getEnrollmentStatistics());
        $this->assertSame(1, $enrollmentService->getPendingCount());

        $dashboard = $dashboardService->getDashboardData();
        $this->assertSame(1, $dashboard['approvedCount']);
        $this->assertSame(1, $dashboard['pendingCount']);
        $this->assertCount(3, $dashboard['recentEnrollments']);
    }

    public function test_admin_dashboard_trend_excludes_enrollments_outside_its_date_range(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $currentEnrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
        ]);
        $secondCurrentEnrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
        ]);
        $previousMonthEnrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
        ]);
        $oldEnrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
        ]);
        $currentEnrollment->created_at = now();
        $currentEnrollment->save();
        $secondCurrentEnrollment->created_at = now();
        $secondCurrentEnrollment->save();
        $previousMonthEnrollment->created_at = now()->subMonth();
        $previousMonthEnrollment->save();
        $oldEnrollment->created_at = now()->startOfMonth()->subMonths(6);
        $oldEnrollment->save();

        $dashboard = (new AdminDashboardService)->getDashboardData();

        $this->assertSame(3, $dashboard['enrollmentTrend']->sum('count'));
        $this->assertSame(1, $dashboard['enrollmentTrend']->get(4)['count']);
        $this->assertSame(2, $dashboard['enrollmentTrend']->last()['count']);
    }
}
