<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Role;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AlertLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function analyst(): User
    {
        $role = Role::create([
            'name' => 'Security Analyst',
            'description' => 'Investigates security events.',
        ]);
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role);
        Sanctum::actingAs($user);

        return $user;
    }

    private function alert(): Alert
    {
        $event = SecurityEvent::create([
            'event_id' => fake()->uuid(),
            'occurred_at' => now(),
            'source_identifier' => 'test-host',
            'category' => 'brute_force',
            'source_ip' => '192.0.2.10',
            'severity' => 'high',
            'processing_status' => 'processed',
        ]);

        return Alert::create([
            'security_event_id' => $event->id,
            'title' => 'Test alert',
            'severity' => 'high',
            'risk_score' => 75,
            'status' => 'new',
        ]);
    }

    public function test_alert_can_be_assigned_investigated_and_resolved(): void
    {
        $analyst = $this->analyst();
        $alert = $this->alert();

        $this->patchJson('/api/alerts/'.$alert->id.'/assign', [
            'assigned_user_id' => $analyst->id,
        ])->assertOk();

        $this->postJson('/api/alerts/'.$alert->id.'/investigate')
            ->assertOk()
            ->assertJsonPath('alert.status', 'investigating');

        $this->postJson('/api/alerts/'.$alert->id.'/resolve', [
            'status' => 'resolved',
            'resolution_reason' => 'Activity was verified and contained.',
        ])->assertOk()
            ->assertJsonPath('alert.status', 'resolved')
            ->assertJsonPath('alert.resolution_reason', 'Activity was verified and contained.');

        $this->postJson('/api/alerts/'.$alert->id.'/investigate')
            ->assertUnprocessable();
    }

    public function test_alert_requires_resolution_reason(): void
    {
        $this->analyst();
        $alert = $this->alert();

        $this->postJson('/api/alerts/'.$alert->id.'/resolve', [
            'status' => 'false_positive',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('resolution_reason');
    }

    public function test_ingestion_combines_rule_and_ml_risk_when_ml_is_available(): void
    {
        $this->analyst();
        Http::fake([
            '*' => Http::response([
                'classification' => 'anomaly',
                'anomaly_score' => 0.8,
                'explanation' => ['source' => 'isolation_forest'],
            ], 200),
        ]);

        $response = $this->postJson('/api/events', [
            'occurred_at' => '2026-12-23T09:00:00Z',
            'source_identifier' => 'api-gateway-01',
            'category' => 'brute_force',
            'source_ip' => '192.0.2.10',
            'description' => 'Repeated failed login attempt',
            'severity' => 'high',
            'request_metadata' => ['method' => 'POST'],
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('detection_results', [
            'detection_source' => 'isolation_forest',
            'classification' => 'anomaly',
        ]);
        $this->assertDatabaseHas('alerts', [
            'risk_score' => 100,
        ]);
    }
}
