<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_open_the_feedback_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('student.feedback.create'))
            ->assertInertia(fn ($page) => $page
                ->component('student-dashboard/feedback'));
    }

    public function test_student_can_submit_feedback_and_the_submission_is_associated_with_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('student.feedback.store'), [
                'rating' => 5,
                'comments' => ' The course portal is easy to use. ',
            ])
            ->assertRedirect(route('student.feedback.create'));

        $feedback = Feedback::query()->sole();

        $this->assertDatabaseHas('student_feedbacks', [
            'id' => $feedback->id,
            'user_id' => $user->id,
            'full_name' => $user->name,
            'email' => $user->email,
            'rating' => 5,
            'comments' => 'The course portal is easy to use.',
        ]);
    }

    public function test_feedback_requires_valid_fields_and_a_rating_from_one_to_five(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->from(route('student.feedback.create'))
            ->post(route('student.feedback.store'), [
                'rating' => 0,
                'comments' => '',
            ])
            ->assertSessionHasErrors(['rating', 'comments']);

        $this->from(route('student.feedback.create'))
            ->post(route('student.feedback.store'), [
                'rating' => 6,
                'comments' => 'Needs improvement.',
            ])
            ->assertSessionHasErrors(['rating']);

        $this->assertDatabaseCount('student_feedbacks', 0);
    }

    public function test_admin_cannot_access_the_student_feedback_page_or_submit_feedback(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('student.feedback.create'))->assertForbidden();
        $this->post(route('student.feedback.store'), [])->assertForbidden();
        $this->assertDatabaseCount('student_feedbacks', 0);
    }
}
