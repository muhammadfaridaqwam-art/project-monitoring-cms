<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('projects.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'name' => 'project-admin',
        ]);

        $this->post(route('login.post'), [
            'name' => 'project-admin',
            'password' => 'password',
        ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_invalid_login_returns_validation_error(): void
    {
        $this->from(route('login'))
            ->post(route('login.post'), [
                'name' => 'unknown-user',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('name');

        $this->assertGuest();
    }
}
