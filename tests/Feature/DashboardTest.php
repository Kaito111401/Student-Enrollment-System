<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))->assertRedirect(route('student.dashboard', absolute: false));

        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('student-dashboard/dashboard'));
    }

    public function test_admin_users_see_the_admin_dashboard()
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard', absolute: false));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin-dashboard/dashboard'));
    }

    public function test_students_cannot_access_admin_resources()
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('courses.index'))->assertForbidden();
    }
}
