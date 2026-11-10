<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_resource_supports_create_read_update_and_delete(): void
    {
        $this->actingAs(User::factory()->create());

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

    public function test_course_units_must_be_between_one_and_two_digits(): void
    {
        $this->actingAs(User::factory()->create());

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
        $this->actingAs(User::factory()->create());
        $user = User::factory()->create();

        $this->postJson(route('students.store'), [
            'user_id' => $user->id,
            'student_firstname' => 'Alex',
            'student_lastname' => 'Rivera',
            'student_email' => 'alex@example.com',
            'student_address' => '10 Main Street',
            'student_gender' => 'Other',
            'student_birthdate' => '2005-03-15',
            'student_nationality' => 'Filipino',
            'student_guardian_name' => 'Jordan Rivera',
            'student_guardian_address' => '10 Main Street',
        ])->assertCreated()
            ->assertJsonPath('student_email', 'alex@example.com');

        $this->assertDatabaseHas('students', [
            'user_id' => $user->id,
            'student_email' => 'alex@example.com',
        ]);
    }

    public function test_enrollment_resource_validates_relations_and_supports_updates(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $response = $this->postJson(route('enrollments.store'), [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => '2026-10-22 09:00:00',
        ]);

        $response->assertCreated()->assertJsonPath('enrollment_status', 'Pending');
        $enrollmentId = $response->json('id');

        $this->patchJson(route('enrollments.update', $enrollmentId), [
            'enrollment_status' => 'Approved',
        ])->assertOk()->assertJsonPath('enrollment_status', 'Approved');

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollmentId,
            'enrollment_status' => 'Approved',
        ]);
    }

    public function test_resource_endpoints_require_authentication(): void
    {
        $this->getJson(route('courses.index'))->assertUnauthorized();
        $this->getJson(route('enrollments.index'))->assertUnauthorized();
        $this->getJson(route('students.index'))->assertUnauthorized();
    }
}
