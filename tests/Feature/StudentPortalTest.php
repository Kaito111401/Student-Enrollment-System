<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        Storage::fake('local');
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $course = Course::factory()->create();

        $this->actingAs($user)
            ->get(route('student.courses.index'))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/course/index')
                ->has('courses.data', 1)
                ->where('hasStudentProfile', true));

        $this->post(route('student.courses.enroll', $course), [
            'year_level' => '2nd Year',
            'document_1' => UploadedFile::fake()->createWithContent('document-1.pdf', '%PDF-1.4 document one'),
            'document_2' => UploadedFile::fake()->createWithContent('document-2.pdf', '%PDF-1.4 document two'),
            'picture_2x2' => UploadedFile::fake()->image('picture.jpg'),
        ])
            ->assertRedirect(route('student.enrollments.index'));

        $enrollment = Enrollment::query()->sole();

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_status' => 'Pending',
            'year_level' => '2nd Year',
        ]);
        Storage::disk('local')->assertExists($enrollment->document_1_path);
        Storage::disk('local')->assertExists($enrollment->document_2_path);
        Storage::disk('local')->assertExists($enrollment->picture_2x2_path);
    }

    public function test_student_enrollment_rejects_unsupported_document_image_formats(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Student::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->from(route('student.courses.enroll.create', $course))
            ->post(route('student.courses.enroll', $course), [
                'year_level' => '2nd Year',
                'document_1' => UploadedFile::fake()->image('document-1.jpg'),
                'document_2' => UploadedFile::fake()->createWithContent('document-2.pdf', '%PDF-1.4 document two'),
                'picture_2x2' => UploadedFile::fake()->image('picture.gif'),
            ])
                ->assertSessionHasErrors(['document_1', 'picture_2x2']);

        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_first_year_requires_three_pdf_documents_and_a_supported_picture(): void
    {
            Storage::fake('local');
            $user = User::factory()->create();
            $student = Student::factory()->create(['user_id' => $user->id]);
            $course = Course::factory()->create();
            $documents = [
                'document_1' => UploadedFile::fake()->createWithContent('document-1.pdf', '%PDF-1.4 document one'),
                'document_2' => UploadedFile::fake()->createWithContent('document-2.pdf', '%PDF-1.4 document two'),
                'picture_2x2' => UploadedFile::fake()->image('picture.png'),
            ];

            $this->actingAs($user)
                ->from(route('student.courses.enroll.create', $course))
                ->post(route('student.courses.enroll', $course), [
                    'year_level' => '1st Year',
                    ...$documents,
                ])
                ->assertSessionHasErrors('document_3');

            $this->assertDatabaseCount('enrollments', 0);

            $this->post(route('student.courses.enroll', $course), [
                'year_level' => '1st Year',
                ...$documents,
                'document_3' => UploadedFile::fake()->createWithContent('document-3.pdf', '%PDF-1.4 document three'),
            ])->assertRedirect(route('student.enrollments.index'));

            $enrollment = Enrollment::query()->sole();
            $this->assertSame($student->id, $enrollment->student_id);
            Storage::disk('local')->assertExists($enrollment->document_3_path);
            Storage::disk('local')->assertExists($enrollment->picture_2x2_path);
    }

    public function test_second_third_and_fourth_year_enrollments_accept_two_pdfs_and_no_third_document(): void
    {
            Storage::fake('local');
            $user = User::factory()->create();
            Student::factory()->create(['user_id' => $user->id]);

            foreach (['2nd Year', '3rd Year', '4th Year'] as $yearLevel) {
                $course = Course::factory()->create();

                $this->actingAs($user)
                    ->post(route('student.courses.enroll', $course), [
                        'year_level' => $yearLevel,
                        'document_1' => UploadedFile::fake()->createWithContent('document-1.pdf', '%PDF-1.4 document one'),
                        'document_2' => UploadedFile::fake()->createWithContent('document-2.pdf', '%PDF-1.4 document two'),
                        'picture_2x2' => UploadedFile::fake()->image('picture.jpeg'),
                    ])
                    ->assertRedirect(route('student.enrollments.index'));
            }

            $this->assertDatabaseCount('enrollments', 3);
            $this->assertDatabaseHas('enrollments', [
                'year_level' => '2nd Year',
                'document_3_path' => null,
            ]);
            $this->assertDatabaseHas('enrollments', [
                'year_level' => '3rd Year',
                'document_3_path' => null,
            ]);
            $this->assertDatabaseHas('enrollments', [
                'year_level' => '4th Year',
                'document_3_path' => null,
            ]);
    }

    public function test_student_can_check_own_enrollment_and_replace_requested_documents(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $otherStudent = Student::factory()->create();
        $course = Course::factory()->create();
        $oldDocumentPath = 'enrollment-documents/'.$student->id.'/old-document-1.pdf';
        $oldPicturePath = 'enrollment-documents/'.$student->id.'/old-picture.jpg';
        $otherEnrollment = Enrollment::create([
            'student_id' => $otherStudent->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'year_level' => '2nd Year',
        ]);
        Storage::disk('local')->put($oldDocumentPath, '%PDF-1.4 old document');
        $document2Path = 'enrollment-documents/'.$student->id.'/document-2.pdf';
        Storage::disk('local')->put($document2Path, '%PDF-1.4 unchanged document');
        Storage::disk('local')->put($oldPicturePath, UploadedFile::fake()->image('picture.jpg')->getContent());
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'year_level' => '2nd Year',
            'document_1_path' => $oldDocumentPath,
            'document_2_path' => $document2Path,
            'picture_2x2_path' => $oldPicturePath,
            'review_note' => 'Please replace Document 1.',
        ]);

        $this->actingAs($user)
            ->get(route('student.enrollments.show', $enrollment))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/enrollment/show')
                ->where('enrollment.id', $enrollment->id)
                ->where('enrollment.review_note', 'Please replace Document 1.')
                ->has('documents', 3)
                ->where('documents.2.isImage', true));

        $this->get(route('student.enrollments.show', $otherEnrollment))->assertNotFound();

        $this->delete(route('student.enrollments.documents.remove', [
            'enrollment' => $enrollment,
            'document' => 'document_1',
        ]))->assertRedirect(route('student.enrollments.show', $enrollment));

        $enrollment->refresh();
        $this->assertNull($enrollment->document_1_path);
        $this->assertSame('Please replace Document 1.', $enrollment->review_note);
        Storage::disk('local')->assertMissing($oldDocumentPath);
        Storage::disk('local')->assertExists($document2Path);
        Storage::disk('local')->assertExists($oldPicturePath);

        $this->post(route('student.enrollments.documents.update', $enrollment), [
            'document_1' => UploadedFile::fake()->createWithContent('replacement.pdf', '%PDF-1.4 replacement document'),
            'picture_2x2' => UploadedFile::fake()->image('replacement.png'),
        ])->assertRedirect(route('student.enrollments.show', $enrollment));

        $enrollment->refresh();
        $this->assertNull($enrollment->review_note);
        $this->assertNotSame($oldDocumentPath, $enrollment->document_1_path);
        $this->assertSame($document2Path, $enrollment->document_2_path);
        $this->assertNotSame($oldPicturePath, $enrollment->picture_2x2_path);
        Storage::disk('local')->assertMissing($oldDocumentPath);
        Storage::disk('local')->assertMissing($oldPicturePath);
        Storage::disk('local')->assertExists($enrollment->document_1_path);
        Storage::disk('local')->assertExists($document2Path);
        Storage::disk('local')->assertExists($enrollment->picture_2x2_path);

        $this->get(route('student.enrollments.document', [
            'enrollment' => $enrollment,
            'document' => 'picture_2x2',
        ]))->assertOk()->assertHeader('content-type', 'image/png');
    }

    public function test_student_can_remove_a_document_from_any_pending_enrollment(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $course = Course::factory()->create();
        $path = 'enrollment-documents/'.$student->id.'/document-1.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 document');
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'year_level' => '2nd Year',
            'document_1_path' => $path,
        ]);

        $this->actingAs($user)
            ->delete(route('student.enrollments.documents.remove', [
                'enrollment' => $enrollment,
                'document' => 'document_1',
            ]))
            ->assertRedirect(route('student.enrollments.show', $enrollment));

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'document_1_path' => null,
        ]);
        Storage::disk('local')->assertMissing($path);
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
            'email' => 'alex.rivera@gmail.com',
        ]);
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('student.profile.edit'))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/profile')
                ->where('student', null)
                ->where('countries.PH', 'Philippines')
                ->where('auth.user.name', 'Alex Taylor Rivera')
                ->where('auth.user.email', 'alex.rivera@gmail.com'));

        $payload = [
            'user_id' => $otherUser->id,
            'student_firstname' => 'Anne-Marie',
            'student_middlename' => 'J.',
            'student_lastname' => "O'Brien",
            'student_email' => $user->email,
            'student_phone' => '+639897898987',
            'student_address' => '10 Main Street',
            'student_gender' => 'Female',
            'student_birthdate' => today()->subYears(18)->addDay()->toDateString(),
            'student_place_of_birth' => 'Manila, Philippines',
            'student_nationality' => 'PH',
            'student_second_nationality' => 'US',
            'student_religion' => 'Christianity',
            'student_guardian_name' => 'Jordan Rivera',
            'student_guardian_phone' => '+639123456789',
            'student_guardian_address' => '10 Main Street',
        ];

        $this->patch(route('student.profile.update'), $payload)
            ->assertSessionHasErrors('student_birthdate');

        $payload['student_birthdate'] = today()->subYears(100)->toDateString();
        $this->patch(route('student.profile.update'), $payload)
            ->assertRedirect(route('student.profile.edit'));

        $payload['student_birthdate'] = today()->subYears(100)->subDay()->toDateString();
        $this->patch(route('student.profile.update'), $payload)
            ->assertSessionHasErrors('student_birthdate');

        $payload['student_birthdate'] = '2005-03-15';
        $payload['student_firstname'] = 'Alex2';
        $payload['student_middlename'] = 'J..';
        $payload['student_lastname'] = "O''Brien";
        $payload['student_guardian_name'] = 'Jordan 2';

        $this->patch(route('student.profile.update'), $payload)
            ->assertSessionHasErrors([
                'student_firstname',
                'student_middlename',
                'student_lastname',
                'student_guardian_name',
            ]);

        $payload['student_firstname'] = 'Anne-Marie';
        $payload['student_middlename'] = 'J.';
        $payload['student_lastname'] = "O'Brien";
        $payload['student_guardian_name'] = 'Jordan Rivera';

        $this->patch(route('student.profile.update'), $payload)
            ->assertRedirect(route('student.profile.edit'));

        $this->assertDatabaseHas('students', [
            'user_id' => $user->id,
            'student_email' => 'alex.rivera@gmail.com',
            'student_firstname' => 'Anne-Marie',
            'student_place_of_birth' => 'Manila, Philippines',
            'student_nationality' => 'PH',
            'student_second_nationality' => 'US',
            'student_religion' => 'Christianity',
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
