<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => "Anne-Marie D'Angelo Ñuñez Jr.",
            'email' => 'test@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'test@gmail.com',
            'name' => "Anne-Marie D'Angelo Ñuñez Jr.",
            'role' => 'student',
        ]);
    }

    public function test_registration_rejects_names_outside_the_allowed_characters(): void
    {
        foreach (['John 3rd', 'Anne--Marie', "O''Brien", 'John..Doe', '<script>alert(1)</script>'] as $index => $name) {
            $this->post('/register', [
                'name' => $name,
                'email' => "invalid{$index}@example.com",
                'password' => 'password',
                'password_confirmation' => 'password',
            ])->assertSessionHasErrors('name');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_unapproved_email_domains(): void
    {
        foreach (['student@kaito.com', 'student@example.com'] as $email) {
            $this->post('/register', [
                'name' => 'Taylor Rivera',
                'email' => $email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])->assertSessionHasErrors('email');
        }

        $this->assertDatabaseCount('users', 0);
    }
}
