<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_logout_with_sanctum(): void
    {
        $role = Role::create([
            'name' => 'Security Analyst',
            'description' => 'Investigates security events.',
        ]);

        $user = User::factory()->create([
            'email' => 'analyst@example.com',
            'password' => 'secure-password',
            'is_active' => true,
        ]);
        $user->roles()->attach($role);

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'secure-password',
        ]);

        $login->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'email', 'roles'],
            ]);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', $user->email);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJson(['message' => 'Logged out']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => 'secure-password',
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'secure-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }
}
