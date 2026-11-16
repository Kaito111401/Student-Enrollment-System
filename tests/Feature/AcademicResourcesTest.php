<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_resource_supports_create_read_update_and_delete(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->postJson(route('courses.store'), [
            'course_code' => 'BIO-101',
            'course_name' => 'Biology',
            'course_description' => 'Introduction to biology.',
            'units' => 3,
        ]);

        $response->assertCreated()->assertJsonPath('course_code', 'BIO-101');
        $courseId = $response->json('id');

        $this->getJson(route('courses.show', $courseId))
            ->assertOk()
            ->assertJsonPath('course_name', 'Biology');

        $this->patchJson(route('courses.update', $courseId), ['units' => 4])
            ->assertOk()
            ->assertJsonPath('units', 4);

        $this->deleteJson(route('courses.destroy', $courseId))->assertNoContent();
        $this->assertDatabaseMissing('courses', ['id' => $courseId]);
    }

    public function test_course_index_lists_selected_fields_with_latest_course_first(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Course::factory()->create([
            'course_code' => 'OLD-101',
            'created_at' => now()->subDay(),
        ]);
        $latestCourse = Course::factory()->create([
            'course_code' => 'NEW-101',
            'created_at' => now(),
        ]);

        $this->get(route('courses.index'))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/course/index')
                ->has('courses.data', 2)
                ->where('courses.data.0.id', $latestCourse->id)
                ->where('courses.data.0.course_code', 'NEW-101')
                ->where('courses.data.0.course_name', $latestCourse->course_name)
                ->where('courses.data.0.course_description', $latestCourse->course_description)
                ->where('courses.data.0.units', $latestCourse->units));
    }

    public function test_course_with_enrollments_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'enrollment_status' => 'Approved',
        ]);

        $this->deleteJson(route('courses.destroy', $course))
            ->assertConflict()
            ->assertJson([
                'message' => 'Cannot delete a course that has enrollments.',
            ]);

        $this->assertDatabaseHas('courses', ['id' => $course->id]);
    }

    public function test_student_index_lists_selected_fields_with_latest_student_first(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Student::factory()->create([
            'student_firstname' => 'Older',
            'created_at' => now()->subDay(),
        ]);
        $latestStudent = Student::factory()->create([
            'student_firstname' => 'Latest',
            'created_at' => now(),
        ]);

        $this->get(route('students.index'))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/student/index')
                ->has('students.data', 2)
                ->where('students.data.0.id', $latestStudent->id)
                ->where('students.data.0.user_id', $latestStudent->user_id)
                ->where('students.data.0.student_firstname', 'Latest')
                ->where('students.data.0.student_lastname', $latestStudent->student_lastname)
                ->where('students.data.0.student_email', $latestStudent->student_email)
                ->where('students.data.0.student_year', $latestStudent->student_year));
    }

    public function test_academic_index_pages_limit_results_to_ten_and_allow_next_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $courses = Course::factory()->count(11)->create();
        $students = Student::factory()->count(11)->create();
        $student = $students->first();
        $course = $courses->first();

        foreach (range(1, 11) as $index) {
            Enrollment::create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'enrollment_date' => now()->subDays($index),
            ]);
        }

        $this->get(route('courses.index'))
            ->assertInertia(fn ($page) => $page
                ->has('courses.data', 10)
                ->where('courses.per_page', 10)
                ->where('courses.total', 11));

        $this->get(route('students.index'))
            ->assertInertia(fn ($page) => $page
                ->has('students.data', 10)
                ->where('students.per_page', 10)
                ->where('students.total', 11));

        $this->get(route('enrollments.index'))
            ->assertInertia(fn ($page) => $page
                ->has('enrollments.data', 10)
                ->where('enrollments.per_page', 10)
                ->where('enrollments.total', 11));

        $this->get(route('courses.index', ['page' => 2]))
            ->assertInertia(fn ($page) => $page
                ->has('courses.data', 1)
                ->where('courses.current_page', 2));

        $this->get(route('students.index', ['page' => 2]))
            ->assertInertia(fn ($page) => $page
                ->has('students.data', 1)
                ->where('students.current_page', 2));

        $this->get(route('enrollments.index', ['page' => 2]))
            ->assertInertia(fn ($page) => $page
                ->has('enrollments.data', 1)
                ->where('enrollments.current_page', 2));

        $this->getJson(route('enrollments.index'))
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('per_page', 10);
    }

    public function test_course_units_must_be_between_one_and_two_digits(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson(route('courses.store'), [
            'course_code' => 'BIO-101',
            'course_name' => 'Biology',
            'course_description' => 'Introduction to biology.',
            'units' => 99,
        ])->assertCreated()
            ->assertJsonPath('units', 99);

        $this->postJson(route('courses.store'), [
            'course_code' => 'BIO-102',
            'course_name' => 'Biology II',
            'course_description' => 'Introduction to biology.',
            'units' => 100,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('units');

        $course = Course::factory()->create();

        $this->patchJson(route('courses.update', $course), [
            'units' => 100,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('units');

        $this->patchJson(route('courses.update', $course), [
            'units' => 99,
        ])->assertOk()
            ->assertJsonPath('units', 99);
    }

    public function test_student_resource_validates_and_persists_student_details(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = User::factory()->create();
        $course = Course::factory()->create([
            'course_code' => 'CS-101',
            'course_name' => 'Computer Science',
        ]);

        $this->postJson(route('students.store'), [
            'user_id' => $user->id,
            'student_firstname' => 'Alex',
            'student_lastname' => 'Rivera',
            'student_email' => 'alex@example.com',
            'student_address' => '10 Main Street',
            'student_gender' => 'Male',
            'student_birthdate' => '2005-03-15',
            'student_nationality' => 'Filipino',
            'student_guardian_name' => 'Jordan Rivera',
            'student_guardian_address' => '10 Main Street',
            'student_year' => '2nd Year',
            'student_program' => $course->course_code,
        ])->assertCreated()
            ->assertJsonPath('student_email', 'alex@example.com')
            ->assertJsonPath('student_year', '2nd Year')
            ->assertJsonPath('student_program', 'CS-101');

        $this->assertDatabaseHas('students', [
            'user_id' => $user->id,
            'student_email' => 'alex@example.com',
            'student_year' => '2nd Year',
            'student_program' => 'CS-101',
        ]);

        $student = Student::where('student_email', 'alex@example.com')->firstOrFail();

        $this->get(route('students.create'))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/student/create')
                ->where('courses.0.course_code', 'CS-101'));

        $this->get(route('students.edit', $student))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/student/edit')
                ->where('courses.0.course_code', 'CS-101'));

        $this->patchJson(route('students.update', $student), [
            'student_program' => 'NOT-A-COURSE',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_program');

        $this->patchJson(route('students.update', $student), [
            'student_year' => '5th Year',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_year');

        $this->patchJson(route('students.update', $student), [
            'student_year' => '4th Year',
        ])->assertOk()
            ->assertJsonPath('student_year', '4th Year');

        $this->patchJson(route('students.update', $student), [
            'student_gender' => 'Other',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_gender');
    }

    public function test_students_must_be_at_least_18_years_old(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = User::factory()->create();
        $payload = [
            'user_id' => $user->id,
            'student_firstname' => 'Alex',
            'student_lastname' => 'Rivera',
            'student_email' => 'alex.birthdate@example.com',
            'student_address' => '10 Main Street',
            'student_gender' => 'Male',
            'student_birthdate' => now()->addDay()->toDateString(),
            'student_nationality' => 'Filipino',
            'student_guardian_name' => 'Jordan Rivera',
            'student_guardian_address' => '10 Main Street',
        ];

        $this->postJson(route('students.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('student_birthdate');

        $payload['student_birthdate'] = today()->subYears(18)->addDay()->toDateString();
        $this->postJson(route('students.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('student_birthdate');

        $payload['student_birthdate'] = today()->subYears(18)->toDateString();
        $response = $this->postJson(route('students.store'), $payload)->assertCreated();
        $studentId = $response->json('id');

        $this->patchJson(route('students.update', $studentId), [
            'student_birthdate' => today()->subYears(18)->addDay()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_birthdate');
    }

    public function test_student_phone_fields_require_ten_digits_after_philippine_country_code(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = User::factory()->create();

        $response = $this->postJson(route('students.store'), [
            'user_id' => $user->id,
            'student_firstname' => 'Alex',
            'student_lastname' => 'Rivera',
            'student_email' => 'alex.phone@example.com',
            'student_phone' => '+639897898987',
            'student_address' => '10 Main Street',
            'student_gender' => 'Female',
            'student_birthdate' => '2005-03-15',
            'student_nationality' => 'Filipino',
            'student_guardian_name' => 'Jordan Rivera',
            'student_guardian_phone' => '+639897898987',
            'student_guardian_address' => '10 Main Street',
        ]);

        $response->assertCreated()
            ->assertJsonPath('student_phone', '+639897898987')
            ->assertJsonPath('student_guardian_phone', '+639897898987');

        $this->assertDatabaseHas('students', [
            'id' => $response->json('id'),
            'student_phone' => '+639897898987',
            'student_guardian_phone' => '+639897898987',
        ]);

        $this->patchJson(route('students.update', $response->json('id')), [
            'student_phone' => '+639123456789',
            'student_guardian_phone' => '+639123456789',
        ])->assertOk()
            ->assertJsonPath('student_phone', '+639123456789')
            ->assertJsonPath('student_guardian_phone', '+639123456789');

        $this->patchJson(route('students.update', $response->json('id')), [
            'student_phone' => '+63989789898',
            'student_guardian_phone' => '+63989789898',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['student_phone', 'student_guardian_phone']);

        $this->patchJson(route('students.update', $response->json('id')), [
            'student_phone' => '+6398978989871',
            'student_guardian_phone' => '+6398978989871',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['student_phone', 'student_guardian_phone']);

        $this->patchJson(route('students.update', $response->json('id')), [
            'student_phone' => '+631111112345',
            'student_guardian_phone' => '+631111112345',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['student_phone', 'student_guardian_phone']);

        $this->patchJson(route('students.update', $response->json('id')), [
            'student_phone' => '+630000012345',
            'student_guardian_phone' => '+630000012345',
        ])->assertOk()
            ->assertJsonPath('student_phone', '+630000012345')
            ->assertJsonPath('student_guardian_phone', '+630000012345');
    }

    public function test_enrollment_resource_validates_relations_and_supports_updates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $response = $this->postJson(route('enrollments.store'), [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => '2026-10-22 09:00:00',
        ]);

        $response->assertCreated()->assertJsonPath('enrollment_status', 'Pending');
        $enrollmentId = $response->json('id');

        $this->getJson(route('enrollments.show', $enrollmentId))
            ->assertOk()
            ->assertJsonPath('student.id', $student->id)
            ->assertJsonPath('course.id', $course->id);

        $this->patchJson(route('enrollments.update', $enrollmentId), [
            'enrollment_status' => 'Approved',
        ])->assertOk()->assertJsonPath('enrollment_status', 'Approved');

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollmentId,
            'enrollment_status' => 'Approved',
        ]);

        $this->deleteJson(route('enrollments.destroy', $enrollmentId))->assertNoContent();
        $this->assertDatabaseMissing('enrollments', ['id' => $enrollmentId]);
    }

    public function test_resource_endpoints_require_authentication(): void
    {
        $this->getJson(route('courses.index'))->assertUnauthorized();
        $this->getJson(route('enrollments.index'))->assertUnauthorized();
        $this->getJson(route('students.index'))->assertUnauthorized();
    }
}
