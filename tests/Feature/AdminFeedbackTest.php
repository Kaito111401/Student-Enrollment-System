<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_all_student_feedback_fields_in_the_feedback_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $olderFeedback = Feedback::create([
            'user_id' => $student->id,
            'full_name' => 'Jordan Lee',
            'email' => 'jordan@example.com',
            'rating' => 3,
            'comments' => 'The enrollment process could be clearer.',
        ]);
        $newerFeedback = Feedback::create([
            'user_id' => $student->id,
            'full_name' => 'Sam Rivera',
            'email' => 'sam@example.com',
            'rating' => 5,
            'comments' => 'Everything works well.',
        ]);
        $olderFeedback->forceFill(['created_at' => now()->subDay()])->save();
        $newerFeedback->forceFill(['created_at' => now()])->save();

        $this->actingAs($admin)
            ->get(route('feedback.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin-dashboard/feedback/index')
                ->where('feedbacks.total', 2)
                ->has('feedbacks.data', 2)
                ->where('feedbacks.data.0.full_name', 'Sam Rivera')
                ->where('feedbacks.data.0.email', 'sam@example.com')
                ->where('feedbacks.data.0.rating', 5)
                ->where('feedbacks.data.0.comments', 'Everything works well.')
                ->where('feedbacks.data.1.full_name', 'Jordan Lee'));
    }

    public function test_students_cannot_access_the_admin_feedback_list(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('feedback.index'))
            ->assertForbidden();
    }
}
