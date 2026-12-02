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
            'year_level' => '1st Year',
            'school_year' => '2026-2027',
        ]);

        $response->assertCreated()
            ->assertJsonPath('course_code', 'BIO-101')
            ->assertJsonPath('year_level', '1st Year')
            ->assertJsonPath('section', '1A')
            ->assertJsonPath('school_year', '2026-2027');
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

    public function test_course_index_sorts_by_year_level_then_course_name(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Course::factory()->create([
            'course_code' => 'BIO-101',
            'course_name' => 'Biology',
            'year_level' => '2nd Year',
        ]);
        $firstCourse = Course::factory()->create([
            'course_code' => 'ZOO-101',
            'course_name' => 'Zoology',
            'year_level' => '1st Year',
        ]);
        $secondCourse = Course::factory()->create([
            'course_code' => 'ART-101',
            'course_name' => 'Art',
            'year_level' => '1st Year',
        ]);

        $this->get(route('courses.index'))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/course/index')
                ->has('courses.data', 3)
                ->where('courses.data.0.id', $secondCourse->id)
                ->where('courses.data.1.id', $firstCourse->id)
                ->where('courses.data.2.course_code', 'BIO-101')
                ->where('courses.data.0.year_level', '1st Year')
                ->where('courses.data.0.section', $secondCourse->section)
                ->where('courses.data.0.school_year', $secondCourse->school_year));
    }

    public function test_sections_increment_per_course_year_and_school_year(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $payload = [
            'course_code' => 'BSCS',
            'course_name' => 'Computer Science',
            'course_description' => 'Computer science program.',
            'units' => 3,
            'year_level' => '1st Year',
            'school_year' => '2026-2027',
        ];

        $first = $this->postJson(route('courses.store'), $payload)->assertCreated()->json();
        $second = $this->postJson(route('courses.store'), $payload)->assertCreated()->json();
        $nextOffering = $this->postJson(route('courses.store'), $payload)->assertCreated()->json();
        $nextSchoolYear = $this->postJson(route('courses.store'), [
            ...$payload,
            'school_year' => '2027-2028',
        ])->assertCreated()->json();
        $secondYear = $this->postJson(route('courses.store'), [
            ...$payload,
            'year_level' => '2nd Year',
        ])->assertCreated()->json();

        $this->assertSame('1A', $first['section']);
        $this->assertSame('1B', $second['section']);
        $this->assertSame('1C', $nextOffering['section']);
        $this->assertSame('1A', $nextSchoolYear['section']);
        $this->assertSame('2A', $secondYear['section']);
    }

    public function test_section_sequence_continues_after_z(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $payload = [
            'course_code' => 'BSCS',
            'course_name' => 'Computer Science',
            'course_description' => 'Computer science program.',
            'units' => 3,
            'year_level' => '1st Year',
            'school_year' => '2026-2027',
        ];
        $lastSection = null;

        for ($index = 0; $index < 27; $index++) {
            $lastSection = $this->postJson(route('courses.store'), $payload)
                ->assertCreated()
                ->json('section');
        }

        $this->assertSame('1AA', $lastSection);
    }

    public function test_course_update_reassigns_section_when_academic_group_changes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $course = Course::factory()->create([
            'course_code' => 'BSCS',
            'year_level' => '1st Year',
            'section' => '1A',
        ]);
        Course::factory()->create([
            'course_code' => 'BSCS',
            'year_level' => '2nd Year',
            'section' => '2A',
        ]);

        $this->putJson(route('courses.update', $course), [
            'course_code' => 'BSCS',
            'course_name' => $course->course_name,
            'course_description' => $course->course_description,
            'units' => $course->units,
            'year_level' => '2nd Year',
            'school_year' => $course->school_year,
        ])
            ->assertOk()
            ->assertJsonPath('section', '2B');
    }

    public function test_legacy_course_can_be_configured_and_gets_a_section(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $course = Course::factory()->create([
            'year_level' => null,
            'section' => null,
            'school_year' => null,
        ]);

        $this->putJson(route('courses.update', $course), [
            'course_code' => 'BSCS',
            'course_name' => $course->course_name,
            'course_description' => $course->course_description,
            'units' => $course->units,
            'year_level' => '3rd Year',
            'school_year' => '2026-2027',
        ])
            ->assertOk()
            ->assertJsonPath('year_level', '3rd Year')
            ->assertJsonPath('section', '3A');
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

    public function test_user_index_includes_accounts_without_profiles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $profiledStudent = Student::factory()->create([
            'student_firstname' => 'Latest',
        ]);
        $otherProfiledStudent = Student::factory()->create();
        $profilelessUser = User::factory()->create([
            'name' => 'New student account',
        ]);

        $this->get(route('students.index'))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/student/index')
                ->has('users.data', 4)
                ->where('users.data', function ($users) use ($admin, $profiledStudent, $otherProfiledStudent, $profilelessUser) {
                    $usersById = collect($users)->keyBy('id');

                    return $usersById->get($admin->id)['role'] === 'admin'
                        && $usersById->has($profilelessUser->id)
                        && $usersById->get($profilelessUser->id)['student'] === null
                        && $usersById->get($profilelessUser->id)['role'] === 'student'
                        && $usersById->get($profiledStudent->user_id)['student']['id'] === $profiledStudent->id
                        && $usersById->get($profiledStudent->user_id)['student']['student_firstname'] === 'Latest'
                        && $usersById->has($otherProfiledStudent->user_id);
                }));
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
                ->has('users.data', 10)
                ->where('users.per_page', 10)
                ->where('users.total', 12));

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
                ->has('users.data', 2)
                ->where('users.current_page', 2));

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
            'year_level' => '1st Year',
            'school_year' => '2026-2027',
        ])->assertCreated()
            ->assertJsonPath('units', 99);

        $this->postJson(route('courses.store'), [
            'course_code' => 'BIO-102',
            'course_name' => 'Biology II',
            'course_description' => 'Introduction to biology.',
            'units' => 100,
            'year_level' => '1st Year',
            'school_year' => '2026-2027',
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

    public function test_course_requires_a_consecutive_school_year_range(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson(route('courses.store'), [
            'course_code' => 'BIO-101',
            'course_name' => 'Biology',
            'course_description' => 'Introduction to biology.',
            'units' => 3,
            'year_level' => '1st Year',
            'school_year' => '2026-2017',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('school_year');
    }

    public function test_admin_cannot_create_students(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/student/create')->assertNotFound();
        $this->postJson('/student', [])->assertNotFound();
    }

    public function test_admin_can_view_and_update_student_details(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $user = $student->user;

        $this->get(route('students.edit', $user))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/student/edit')
                ->where('user.id', $user->id)
                ->where('student.student_firstname', $student->student_firstname)
                ->where('student.student_middlename', $student->student_middlename)
                ->where('student.student_lastname', $student->student_lastname)
                ->where('student.student_email', $student->student_email)
                ->where('student.student_phone', $student->student_phone)
                ->where('student.student_address', $student->student_address)
                ->where('student.student_gender', $student->student_gender)
                ->where('student.student_birthdate', $student->student_birthdate)
                ->where('student.student_nationality', $student->student_nationality)
                ->where('student.student_religion', $student->student_religion)
                ->where('student.student_guardian_name', $student->student_guardian_name)
                ->where('student.student_guardian_phone', $student->student_guardian_phone)
                ->where('student.student_guardian_address', $student->student_guardian_address)
                ->where('student.id', $student->id));

        $this->patchJson(route('students.update', $user), [
            'student_gender' => 'Other',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_gender');
    }

    public function test_admin_can_create_a_student_profile_for_an_existing_user(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = User::factory()->create([
            'name' => 'Alex Rivera',
            'email' => 'alex.rivera@gmail.com',
        ]);

        $this->get(route('students.edit', $user))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/student/edit')
                ->where('user.id', $user->id)
                ->where('student', null)
                ->where('countries.PH', 'Philippines'));

        $this->put(route('students.update', $user), [
            'student_firstname' => 'Alex',
            'student_middlename' => null,
            'student_lastname' => 'Rivera',
            'student_email' => $user->email,
            'student_phone' => null,
            'student_address' => '10 Main Street',
            'student_region' => 'NCR',
            'student_province' => null,
            'student_city' => 'Quezon City',
            'student_barangay' => 'Bagong Pag-asa',
            'student_postal_code' => '1105',
            'student_gender' => 'Female',
            'student_birthdate' => '2005-03-15',
            'student_place_of_birth' => 'Manila, Philippines',
            'student_nationality' => 'PH',
            'student_second_nationality' => 'US',
            'student_religion' => null,
            'student_guardian_name' => 'Jordan Rivera',
            'student_guardian_phone' => null,
            'student_guardian_address' => '10 Main Street',
        ])->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('students', [
            'user_id' => $user->id,
            'student_firstname' => 'Alex',
            'student_email' => $user->email,
            'student_place_of_birth' => 'Manila, Philippines',
            'student_nationality' => 'PH',
            'student_second_nationality' => 'US',
        ]);
    }

    public function test_admin_student_profile_names_use_the_allowed_characters(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $user = $student->user;

        $this->patchJson(route('students.update', $user), [
            'student_firstname' => 'Anne--Marie',
            'student_middlename' => 'J..',
            'student_lastname' => 'Rivera2',
            'student_guardian_name' => 'Jordan <script>',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'student_firstname',
                'student_middlename',
                'student_lastname',
                'student_guardian_name',
            ]);

        $this->patchJson(route('students.update', $user), [
            'student_firstname' => 'Anne-Marie',
            'student_middlename' => 'J.',
            'student_lastname' => "O'Brien",
            'student_guardian_name' => 'Ñuñez',
        ])->assertOk()
            ->assertJsonPath('student_firstname', 'Anne-Marie')
            ->assertJsonPath('student_middlename', 'J.')
            ->assertJsonPath('student_lastname', "O'Brien")
            ->assertJsonPath('student_guardian_name', 'Ñuñez');
    }

    public function test_admin_can_change_a_student_role_and_the_user_is_routed_to_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create([
            'student_firstname' => 'Alex',
            'student_lastname' => 'Rivera',
            'student_email' => 'alex.rivera@example.com',
            'student_gender' => 'Female',
            'student_nationality' => 'PH',
            'student_guardian_name' => 'Jordan Rivera',
            'student_phone' => null,
            'student_guardian_phone' => null,
        ]);
        $user = $student->user;

        $this->patch(route('students.role.update', $user), [
            'role' => 'admin',
        ])->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);

        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_admin_profile_update_rejects_unknown_roles(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $user = $student->user;

        $this->patchJson(route('students.role.update', $user), [
            'role' => 'superadmin',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'student',
        ]);
    }

    public function test_admin_can_change_an_admin_without_a_profile_to_student_without_filling_profile_fields(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = User::factory()->create(['role' => 'admin']);

        $this->get(route('students.edit', $user))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/student/edit')
                ->where('user.id', $user->id)
                ->where('user.role', 'admin')
                ->where('student', null)
                ->where('canChangeRole', true));

        $this->patch(route('students.role.update', $user), [
            'role' => 'student',
        ])->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'student',
        ]);
        $this->assertDatabaseMissing('students', ['user_id' => $user->id]);

        $this->get(route('students.edit', $user))
            ->assertInertia(fn ($page) => $page
                ->where('user.role', 'student')
                ->where('student', null));
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->patchJson(route('students.role.update', $admin), [
            'role' => 'student',
        ])->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_delete_an_incomplete_student_account(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = User::factory()->create();

        $this->delete(route('students.destroy', $user))
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_student_birthdate_must_be_between_18_and_100_years_ago(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $user = $student->user;

        $this->patchJson(route('students.update', $user), [
            'student_birthdate' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_birthdate');

        $this->patchJson(route('students.update', $user), [
            'student_birthdate' => today()->subYears(18)->addDay()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_birthdate');

        $this->patchJson(route('students.update', $user), [
            'student_birthdate' => today()->subYears(100)->toDateString(),
        ])->assertOk();

        $this->patchJson(route('students.update', $user), [
            'student_birthdate' => today()->subYears(100)->subDay()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_birthdate');
    }

    public function test_student_phone_fields_require_ten_digits_starting_with_nine(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $user = $student->user;

        $this->patchJson(route('students.update', $user), [
            'student_phone' => '+639123456789',
            'student_guardian_phone' => '+639123456789',
        ])->assertOk()
            ->assertJsonPath('student_phone', '+639123456789')
            ->assertJsonPath('student_guardian_phone', '+639123456789');

        $this->patchJson(route('students.update', $user), [
            'student_phone' => '+63989789898',
            'student_guardian_phone' => '+63989789898',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['student_phone', 'student_guardian_phone']);

        $this->patchJson(route('students.update', $user), [
            'student_phone' => '+638123456789',
            'student_guardian_phone' => '+638123456789',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['student_phone', 'student_guardian_phone']);

        $this->patchJson(route('students.update', $user), [
            'student_phone' => '+6398978989871',
            'student_guardian_phone' => '+6398978989871',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['student_phone', 'student_guardian_phone']);

        $this->patchJson(route('students.update', $user), [
            'student_phone' => '+631111112345',
            'student_guardian_phone' => '+631111112345',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['student_phone', 'student_guardian_phone']);

        $this->patchJson(route('students.update', $user), [
            'student_phone' => '+630000012345',
            'student_guardian_phone' => '+630000012345',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['student_phone', 'student_guardian_phone']);
    }

    public function test_student_email_requires_an_allowed_email_provider(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = Student::factory()->create()->user;

        foreach (['student@kaito.com', 'student@example.com'] as $email) {
            $this->patchJson(route('students.update', $user), [
                'student_email' => $email,
            ])->assertUnprocessable()
                ->assertJsonValidationErrors('student_email');
        }
    }

    public function test_student_demographic_fields_validate_country_codes_and_religion_options(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = Student::factory()->create()->user;

        $this->patchJson(route('students.update', $user), [
            'student_nationality' => 'Filipino',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_nationality');

        $this->patchJson(route('students.update', $user), [
            'student_nationality' => 'PH',
            'student_second_nationality' => 'PH',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_second_nationality');

        $this->patchJson(route('students.update', $user), [
            'student_religion' => 'Made up religion',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_religion');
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
