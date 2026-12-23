<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_analyst_can_read_dashboard_metrics(): void
    {
        $role = Role::create(['name' => 'Security Analyst']);
        $analyst = User::factory()->create(['is_active' => true]);
        $analyst->roles()->attach($role);
        Sanctum::actingAs($analyst);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'metrics' => [
                    'total_events',
                    'detected_anomalies',
                    'open_alerts',
                    'open_incidents',
                ],
                'event_severity',
                'alert_severity',
                'alert_resolution',
                'recent_events',
                'recent_incidents',
                'model_status',
                'system_health',
            ]);
    }

    public function test_ingestion_client_cannot_read_dashboard(): void
    {
        $role = Role::create(['name' => 'Ingestion Client']);
        $client = User::factory()->create(['is_active' => true]);
        $client->roles()->attach($role);
        Sanctum::actingAs($client);

        $this->getJson('/api/dashboard')
            ->assertForbidden();
    }
}
