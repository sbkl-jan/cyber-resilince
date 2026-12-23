<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventIngestionTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsIngestionClient(): User
    {
        $role = Role::create([
            'name' => 'Ingestion Client',
            'description' => 'Telemetry submission only.',
        ]);

        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_ingestion_client_can_ingest_and_redact_sensitive_metadata(): void
    {
        $this->actingAsIngestionClient();

        $response = $this->postJson('/api/events', [
            'occurred_at' => '2026-12-23T09:00:00Z',
            'source_identifier' => 'api-gateway-01',
            'category' => 'brute_force',
            'source_ip' => '192.0.2.10',
            'description' => 'Repeated failed login attempt',
            'severity' => 'high',
            'request_metadata' => [
                'method' => 'POST',
                'authorization' => 'Bearer secret',
                'password' => 'password-value',
            ],
        ]);
        $response->assertCreated()
            ->assertJsonPath('event.processing_status', 'processed')
            ->assertJsonPath('event.request_metadata.authorization', '[REDACTED]')
            ->assertJsonPath('event.request_metadata.password', '[REDACTED]')
            ->assertJsonPath('event.features.feature_schema_version', 'v1');

        $this->assertDatabaseHas('detection_results', [
            'detection_source' => 'rule',
            'classification' => 'suspicious',
        ]);
        $this->assertDatabaseHas('alerts', [
            'severity' => 'high',
        ]);
    }

    public function test_invalid_event_category_is_rejected(): void
    {
        $this->actingAsIngestionClient();

        $this->postJson('/api/events', [
            'occurred_at' => '2026-12-23T09:00:00Z',
            'source_identifier' => 'host-01',
            'category' => 'malware_scan',
            'severity' => 'medium',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('category');
    }

    public function test_security_analyst_can_submit_events(): void
    {
        $role = Role::create(['name' => 'Security Analyst']);
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role);
        Sanctum::actingAs($user);

        $this->postJson('/api/events', [
            'occurred_at' => '2026-12-23T09:00:00Z',
            'source_identifier' => 'host-01',
            'category' => 'unknown',
            'severity' => 'low',
        ])->assertCreated();
    }
}
