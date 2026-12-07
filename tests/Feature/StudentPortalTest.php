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

    public function test_student_can_open_the_about_page_but_admin_cannot(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('student.about'))
            ->assertInertia(fn ($page) => $page->component('student-dashboard/about'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('student.about'))
            ->assertForbidden();
    }

    public function test_dashboard_shows_only_the_authenticated_students_enrollment_activity(): void
    {
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $course = Course::factory()->create([
            'course_code' => 'BSCS',
            'year_level' => '2nd Year',
            'section' => '2A',
        ]);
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
        $course = Course::factory()->create([
            'year_level' => '2nd Year',
            'section' => '2A',
        ]);

        $this->actingAs($user)
            ->get(route('student.courses.index'))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/course/index')
                ->has('courses.data', 1)
                ->where('courses.data.0.id', $course->id)
                ->where('hasStudentProfile', true));

        $this->from(route('student.courses.enroll.create', $course))
            ->post(route('student.courses.enroll', $course), [
                'semester' => '1st Semester',
                'student_type' => 'Transferee',
                'document_1' => UploadedFile::fake()->createWithContent('document-1.pdf', '%PDF-1.4 document one'),
                'document_2' => UploadedFile::fake()->createWithContent('document-2.pdf', '%PDF-1.4 document two'),
                'picture_2x2' => UploadedFile::fake()->image('picture.jpg'),
            ])
            ->assertSessionHasErrors('document_3');

        $this->post(route('student.courses.enroll', $course), [
            'semester' => '1st Semester',
            'student_type' => 'Transferee',
            'document_1' => UploadedFile::fake()->createWithContent('document-1.pdf', '%PDF-1.4 document one'),
            'document_2' => UploadedFile::fake()->createWithContent('document-2.pdf', '%PDF-1.4 document two'),
            'document_3' => UploadedFile::fake()->createWithContent('document-3.pdf', '%PDF-1.4 document three'),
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
            'student_type' => 'Transferee',
            'semester' => '1st Semester',
        ]);
        Storage::disk('local')->assertExists($enrollment->document_1_path);
        Storage::disk('local')->assertExists($enrollment->document_2_path);
        Storage::disk('local')->assertExists($enrollment->document_3_path);
        Storage::disk('local')->assertExists($enrollment->picture_2x2_path);

        $this->get(route('student.enrollments.show', $enrollment))
            ->assertInertia(fn ($page) => $page
                ->where('documents.0.label', 'Official Transcript of Records (TOR) / Certified Copy of Grades')
                ->where('documents.1.label', 'Honorable Dismissal / Certificate of Transfer Credentials')
                ->where('documents.2.label', 'Certificate of Good Moral Character'));
    }

    public function test_student_enrollment_rejects_client_supplied_enrollment_identity_and_status(): void
    {
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $otherStudent = Student::factory()->create();
        $course = Course::factory()->create(['year_level' => '2nd Year']);

        $this->actingAs($user)
            ->post(route('student.courses.enroll', $course), [
                'student_id' => $otherStudent->id,
                'course_id' => $course->id,
                'enrollment_date' => '2020-01-01',
                'enrollment_status' => 'Approved',
                'semester' => '1st Semester',
                'student_type' => 'Continuing',
                'picture_2x2' => UploadedFile::fake()->image('picture.jpg'),
            ])
            ->assertSessionHasErrors([
                'student_id',
                'course_id',
                'enrollment_date',
                'enrollment_status',
            ]);

        $this->assertDatabaseCount('enrollments', 0);
        $this->assertSame(0, $student->enrollments()->count());
    }

    public function test_legacy_courses_are_hidden_from_students_until_academic_details_are_configured(): void
    {
        $user = User::factory()->create();
        Student::factory()->create(['user_id' => $user->id]);
        $legacyCourse = Course::factory()->create([
            'year_level' => null,
            'section' => null,
            'semester' => null,
            'school_year' => null,
        ]);
        $availableCourse = Course::factory()->create();

        $this->actingAs($user)
            ->get(route('student.courses.index'))
            ->assertInertia(fn ($page) => $page
                ->has('courses.data', 1)
                ->where('courses.data.0.id', $availableCourse->id));

        $this->get(route('student.courses.enroll.create', $legacyCourse))
            ->assertRedirect(route('student.courses.index'))
            ->assertSessionHas('error');
    }

    public function test_student_enrollment_rejects_unsupported_document_image_formats(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Student::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->from(route('student.courses.enroll.create', $course))
            ->post(route('student.courses.enroll', $course), [
                'semester' => '1st Semester',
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
                'semester' => '1st Semester',
                'student_type' => 'Freshman',
                ...$documents,
            ])
            ->assertSessionHasErrors('document_3');

        $this->assertDatabaseCount('enrollments', 0);

        $this->post(route('student.courses.enroll', $course), [
            'semester' => '1st Semester',
            'student_type' => 'Freshman',
            ...$documents,
            'document_3' => UploadedFile::fake()->createWithContent('document-3.pdf', '%PDF-1.4 document three'),
        ])->assertRedirect(route('student.enrollments.index'));

        $enrollment = Enrollment::query()->sole();
        $this->assertSame($student->id, $enrollment->student_id);
        Storage::disk('local')->assertExists($enrollment->document_3_path);
        Storage::disk('local')->assertExists($enrollment->picture_2x2_path);

        $this->get(route('student.enrollments.show', $enrollment))
            ->assertInertia(fn ($page) => $page
                ->where('documents.2.label', 'Certificate of Good Moral Character'));
    }

    public function test_first_year_transferees_upload_transfer_documents(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Student::factory()->create(['user_id' => $user->id]);
        $course = Course::factory()->create(['year_level' => '1st Year']);

        $this->actingAs($user)
            ->post(route('student.courses.enroll', $course), [
                'semester' => '1st Semester',
                'student_type' => 'Transferee',
                'document_1' => UploadedFile::fake()->createWithContent('tor.pdf', '%PDF-1.4 transcript'),
                'document_2' => UploadedFile::fake()->createWithContent('dismissal.pdf', '%PDF-1.4 credentials'),
                'document_3' => UploadedFile::fake()->createWithContent('moral.pdf', '%PDF-1.4 moral certificate'),
                'picture_2x2' => UploadedFile::fake()->image('picture.jpg'),
            ])
            ->assertRedirect(route('student.enrollments.index'));

        $enrollment = Enrollment::query()->sole();
        $this->assertSame('Transferee', $enrollment->student_type);

        $this->get(route('student.enrollments.show', $enrollment))
            ->assertInertia(fn ($page) => $page
                ->where('documents.0.label', 'Official Transcript of Records (TOR) / Certified Copy of Grades')
                ->where('documents.1.label', 'Honorable Dismissal / Certificate of Transfer Credentials')
                ->where('documents.2.label', 'Certificate of Good Moral Character'));
    }

    public function test_continuing_students_in_years_two_through_four_only_upload_a_picture(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Student::factory()->create(['user_id' => $user->id]);

        foreach (['2nd Year', '3rd Year', '4th Year'] as $yearLevel) {
            $course = Course::factory()->create([
                'year_level' => $yearLevel,
                'section' => (string) (array_search($yearLevel, ['1st Year', '2nd Year', '3rd Year', '4th Year'], true) + 1).'A',
            ]);

            $this->actingAs($user)
                ->from(route('student.courses.enroll.create', $course))
                ->post(route('student.courses.enroll', $course), [
                    'semester' => '1st Semester',
                    'student_type' => 'Continuing',
                ])
                ->assertSessionHasErrors('picture_2x2');

            $this->actingAs($user)
                ->from(route('student.courses.enroll.create', $course))
                ->post(route('student.courses.enroll', $course), [
                    'semester' => '1st Semester',
                    'student_type' => 'Continuing',
                    'document_1' => UploadedFile::fake()->createWithContent('unexpected.pdf', '%PDF-1.4 unexpected'),
                    'picture_2x2' => UploadedFile::fake()->image('picture.jpeg'),
                ])
                ->assertSessionHasErrors('document_1');

            $this->actingAs($user)
                ->from(route('student.courses.enroll.create', $course))
                ->post(route('student.courses.enroll', $course), [
                    'semester' => '1st Semester',
                    'picture_2x2' => UploadedFile::fake()->image('picture.jpeg'),
                ])
                ->assertSessionHasErrors('student_type');

            $this->post(route('student.courses.enroll', $course), [
                'semester' => '1st Semester',
                'student_type' => 'Continuing',
                'picture_2x2' => UploadedFile::fake()->image('picture.jpeg'),
            ])
                ->assertRedirect(route('student.enrollments.index'));
        }

        $this->assertDatabaseCount('enrollments', 3);
        $this->assertDatabaseHas('enrollments', [
            'year_level' => '2nd Year',
            'student_type' => 'Continuing',
            'document_1_path' => null,
            'document_2_path' => null,
            'document_3_path' => null,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'year_level' => '3rd Year',
            'student_type' => 'Continuing',
            'document_1_path' => null,
            'document_2_path' => null,
            'document_3_path' => null,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'year_level' => '4th Year',
            'student_type' => 'Continuing',
            'document_1_path' => null,
            'document_2_path' => null,
            'document_3_path' => null,
        ]);

        $continuingEnrollment = Enrollment::query()->where('student_type', 'Continuing')->firstOrFail();
        $this->post(route('student.enrollments.documents.update', $continuingEnrollment), [
            'picture_2x2' => UploadedFile::fake()->image('replacement.jpeg'),
        ])->assertRedirect(route('student.enrollments.show', $continuingEnrollment));

        $this->post(route('student.enrollments.documents.update', $continuingEnrollment), [
            'document_1' => UploadedFile::fake()->createWithContent('unexpected.pdf', '%PDF-1.4 unexpected'),
            'picture_2x2' => UploadedFile::fake()->image('replacement.jpeg'),
        ])->assertSessionHasErrors('document_1');
    }

    public function test_course_search_filters_by_code_year_level_and_school_year_and_can_list_every_course(): void
    {
        $user = User::factory()->create();
        Student::factory()->create(['user_id' => $user->id]);
        $matchingCourse = Course::factory()->create([
            'course_code' => 'BSCS',
            'year_level' => '1st Year',
            'section' => '1A',
            'school_year' => '2026-2027',
        ]);
        Course::factory()->create([
            'course_code' => 'BSCS',
            'year_level' => '2nd Year',
            'section' => '2A',
            'school_year' => '2026-2027',
        ]);
        Course::factory()->create([
            'course_code' => 'BSIT',
            'year_level' => '1st Year',
            'section' => '1B',
            'school_year' => '2027-2028',
        ]);

        $this->actingAs($user)
            ->get(route('student.courses.index', [
                'search' => 'bscs',
                'year_level' => '1st Year',
                'school_year' => '2026-2027',
                'semester' => '2nd Semester',
            ]))
            ->assertInertia(fn ($page) => $page
                ->has('courses.data', 1)
                ->where('courses.data.0.id', $matchingCourse->id)
                ->where('filters.semester', '2nd Semester')
                ->where('availableSchoolYears', ['2027-2028', '2026-2027']));

        $this->get(route('student.courses.index', [
            'semester' => '2nd Semester',
        ]))
            ->assertInertia(fn ($page) => $page
                ->has('courses.data', 3)
                ->where('filters.semester', '2nd Semester'));

        $this->get(route('student.courses.enroll.create', [
            'course' => $matchingCourse->id,
            'semester' => '2nd Semester',
        ]))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/enrollment/create')
                ->where('semester', '2nd Semester'));
    }

    public function test_students_can_enroll_again_in_a_course_for_a_different_semester(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $course = Course::factory()->create(['year_level' => '2nd Year']);
        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'enrollment_status' => 'Pending',
            'year_level' => '2nd Year',
            'semester' => '1st Semester',
        ]);

        $documents = [
            'document_1' => UploadedFile::fake()->createWithContent('document-1.pdf', '%PDF-1.4 document one'),
            'document_2' => UploadedFile::fake()->createWithContent('document-2.pdf', '%PDF-1.4 document two'),
            'document_3' => UploadedFile::fake()->createWithContent('document-3.pdf', '%PDF-1.4 document three'),
            'picture_2x2' => UploadedFile::fake()->image('picture.jpg'),
        ];

        $this->actingAs($user)
            ->post(route('student.courses.enroll', $course), [
                'semester' => '1st Semester',
                'student_type' => 'Transferee',
                ...$documents,
            ])
            ->assertRedirect(route('student.courses.index'))
            ->assertSessionHas('error');

        $this->post(route('student.courses.enroll', $course), [
            'semester' => '2nd Semester',
            'student_type' => 'Transferee',
            ...$documents,
        ])->assertRedirect(route('student.enrollments.index'));

        $this->assertDatabaseCount('enrollments', 2);
        $this->assertDatabaseHas('enrollments', [
            'course_id' => $course->id,
            'semester' => '2nd Semester',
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
            'student_region' => 'NCR',
            'student_province' => null,
            'student_city' => 'Quezon City',
            'student_barangay' => 'Bagong Pag-asa',
            'student_postal_code' => '1105',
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

        $payload['student_postal_code'] = '123';
        $this->patch(route('student.profile.update'), $payload)
            ->assertSessionHasErrors('student_postal_code');
        $payload['student_postal_code'] = '1105';

        $payload['student_region'] = 'Central Luzon';
        $payload['student_province'] = null;
        $this->patch(route('student.profile.update'), $payload)
            ->assertSessionHasErrors('student_province');
        $payload['student_region'] = 'NCR';
        $payload['student_province'] = null;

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
            'student_region' => 'NCR',
            'student_city' => 'Quezon City',
            'student_barangay' => 'Bagong Pag-asa',
            'student_postal_code' => '1105',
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
