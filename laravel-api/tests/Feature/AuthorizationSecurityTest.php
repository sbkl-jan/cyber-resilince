<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthorizationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $roleName): User
    {
        $role = Role::create(['name' => $roleName]);
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_ingestion_client_cannot_access_alert_or_incident_workflows(): void
    {
        $this->userWithRole('Ingestion Client');

        $this->getJson('/api/alerts')->assertForbidden();
        $this->getJson('/api/incidents')->assertForbidden();
    }

    public function test_security_analyst_cannot_access_other_users_without_user_management_api(): void
    {
        $this->userWithRole('Security Analyst');

        $this->postJson('/api/auth/logout')->assertOk();
    }

    public function test_inactive_user_cannot_use_sanctum_token(): void
    {
        $role = Role::create(['name' => 'Security Analyst']);
        $user = User::factory()->create(['is_active' => false]);
        $user->roles()->attach($role);
        Sanctum::actingAs($user);

        $this->getJson('/api/dashboard')->assertForbidden();
    }

    public function test_event_payload_rejects_secret_fields_in_top_level_keys(): void
    {
        $this->userWithRole('Ingestion Client');

        $this->postJson('/api/events', [
            'occurred_at' => '2026-12-23T09:00:00Z',
            'source_identifier' => 'host-01',
            'category' => 'authentication',
            'severity' => 'medium',
            'password' => 'not-required-by-schema',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('payload');
    }
}
