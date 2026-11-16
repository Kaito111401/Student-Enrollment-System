<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_only_the_authenticated_students_enrollment_activity(): void
    {
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $course = Course::factory()->create();
        $otherStudent = Student::factory()->create();
        $otherCourse = Course::factory()->create();

        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now()->subDay(),
            'enrollment_status' => 'Approved',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $otherCourse->id,
            'enrollment_date' => now(),
            'enrollment_status' => 'Pending',
        ]);
        Enrollment::create([
            'student_id' => $otherStudent->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'enrollment_status' => 'Pending',
        ]);

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/dashboard')
                ->where('studentName', $student->full_name)
                ->where('currentCourseCount', 1)
                ->where('pendingCount', 1)
                ->has('currentCourses', 1)
                ->has('recentActivities', 2));
    }

    public function test_students_can_browse_courses_and_submit_an_enrollment_for_their_own_profile(): void
    {
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $course = Course::factory()->create();

        $this->actingAs($user)
            ->get(route('student.courses.index'))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/course/index')
                ->has('courses.data', 1)
                ->where('hasStudentProfile', true));

        $this->post(route('student.courses.enroll', $course))
            ->assertRedirect(route('student.enrollments.index'));

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_status' => 'Pending',
        ]);
    }

    public function test_students_must_complete_their_profile_before_enrolling(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $this->actingAs($user)
            ->post(route('student.courses.enroll', $course))
            ->assertRedirect(route('student.profile.edit'));

        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_students_can_create_and_update_only_their_own_student_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Alex Taylor Rivera',
            'email' => 'alex.rivera@example.com',
        ]);
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('student.profile.edit'))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/profile')
                ->where('student', null)
                ->where('auth.user.name', 'Alex Taylor Rivera')
                ->where('auth.user.email', 'alex.rivera@example.com'));

        $payload = [
            'user_id' => $otherUser->id,
            'student_firstname' => 'Alex',
            'student_middlename' => 'Taylor',
            'student_lastname' => 'Rivera',
            'student_email' => $user->email,
            'student_phone' => '+639897898987',
            'student_address' => '10 Main Street',
            'student_gender' => 'Female',
            'student_birthdate' => today()->subYears(18)->addDay()->toDateString(),
            'student_nationality' => 'Filipino',
            'student_religion' => 'Christian',
            'student_guardian_name' => 'Jordan Rivera',
            'student_guardian_phone' => '+639123456789',
            'student_guardian_address' => '10 Main Street',
            'student_program' => null,
            'student_year' => '2nd Year',
        ];

        $this->patch(route('student.profile.update'), $payload)
            ->assertSessionHasErrors('student_birthdate');

        $payload['student_birthdate'] = '2005-03-15';

        $this->patch(route('student.profile.update'), $payload)
            ->assertRedirect(route('student.profile.edit'));

        $this->assertDatabaseHas('students', [
            'user_id' => $user->id,
            'student_email' => 'alex.rivera@example.com',
            'student_firstname' => 'Alex',
        ]);
        $this->assertDatabaseMissing('students', ['user_id' => $otherUser->id]);

        $payload['student_firstname'] = 'Alexandra';
        $this->patch(route('student.profile.update'), $payload)
            ->assertRedirect(route('student.profile.edit'));

        $this->assertDatabaseHas('students', [
            'user_id' => $user->id,
            'student_firstname' => 'Alexandra',
        ]);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_admins_cannot_access_student_portal_pages(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('student.dashboard'))->assertForbidden();
    }

    public function test_legacy_student_profile_url_redirects_to_settings(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/student/profile')
            ->assertRedirect(route('student.profile.edit', absolute: false));
    }
}
