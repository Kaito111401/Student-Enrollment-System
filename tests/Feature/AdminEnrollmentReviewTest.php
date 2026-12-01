<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminEnrollmentReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_enrollment_list_defaults_to_pending_and_can_show_all(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $pending = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'enrollment_status' => 'Pending',
        ]);
        $approved = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now()->subDay(),
            'enrollment_status' => 'Approved',
        ]);

        $this->get(route('enrollments.index'))
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/enrollment/index')
                ->where('statusFilter', 'Pending')
                ->where('pendingCount', 1)
                ->has('enrollments.data', 1)
                ->where('enrollments.data.0.id', $pending->id));

        $this->get(route('enrollments.index', ['status' => 'All']))
            ->assertInertia(fn ($page) => $page
                ->where('statusFilter', 'All')
                ->has('enrollments.data', 2));

        $this->get(route('enrollments.index', [
            'status' => 'All',
            'enrollment_id' => $approved->id,
        ]))
            ->assertInertia(fn ($page) => $page
                ->where('selectedEnrollmentId', $approved->id)
                ->has('enrollments.data', 1)
                ->where('enrollments.data.0.id', $approved->id));
    }

    public function test_admin_can_accept_or_decline_a_pending_enrollment(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $accepted = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
        ]);
        $declined = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
        ]);

        $this->post(route('enrollments.review', $accepted), ['action' => 'approve'])
            ->assertRedirect(route('enrollments.show', $accepted));
        $this->assertDatabaseHas('enrollments', ['id' => $accepted->id, 'enrollment_status' => 'Approved']);

        $this->post(route('enrollments.review', $declined), ['action' => 'decline'])
            ->assertRedirect(route('enrollments.show', $declined));
        $this->assertDatabaseHas('enrollments', ['id' => $declined->id, 'enrollment_status' => 'Cancelled']);
    }

    public function test_admin_can_send_a_modification_request_that_the_student_can_view(): void
    {
        $user = User::factory()->create();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $course = Course::factory()->create();
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post(route('enrollments.review', $enrollment), [
            'action' => 'request_changes',
            'note' => 'Please update your <b>program</b>.',
        ])->assertRedirect(route('enrollments.show', $enrollment));

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'enrollment_status' => 'Pending',
            'review_note' => 'Please update your program.',
        ]);

        $this->actingAs($user)
            ->get(route('student.enrollments.index'))
            ->assertInertia(fn ($page) => $page
                ->where('enrollments.data.0.review_note', 'Please update your program.'));
    }

    public function test_modification_request_requires_a_note_and_only_pending_enrollments_can_be_reviewed(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
        ]);

        $this->postJson(route('enrollments.review', $enrollment), [
            'action' => 'request_changes',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('note');

        $enrollment->update(['enrollment_status' => 'Approved']);
        $this->postJson(route('enrollments.review', $enrollment), [
            'action' => 'decline',
        ])->assertConflict();
    }

    public function test_admin_can_view_enrollment_details_and_documents_inline(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('enrollment-documents/document.pdf', '%PDF-test');
        $picture = \Illuminate\Http\UploadedFile::fake()->image('picture.jpg');
        $picturePath = $picture->storeAs('enrollment-documents', 'picture.jpg', 'local');

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrollment_date' => now(),
            'year_level' => '1st Year',
            'document_1_path' => 'enrollment-documents/document.pdf',
            'picture_2x2_path' => $picturePath,
        ]);

        $this->get(route('enrollments.show', $enrollment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/enrollment/show')
                ->where('enrollment.id', $enrollment->id)
                ->has('documents', 2)
                ->where('documents.0.label', 'Form 137 / Senior High Report Card')
                ->where('documents.1.label', '2x2 Picture')
                ->where('documents.1.isImage', true)
                ->where('documents.0.url', route('enrollments.document', [
                    'enrollment' => $enrollment->id,
                    'document' => 'document_1',
                ], absolute: false)));

        $this->get(route('enrollments.document', [
            'enrollment' => $enrollment,
            'document' => 'document_1',
        ]))
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename="document.pdf"');

        $this->get(route('enrollments.document', [
            'enrollment' => $enrollment,
            'document' => 'picture_2x2',
        ]))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg')
            ->assertHeader('content-disposition', 'inline; filename="picture.jpg"');
    }
}
