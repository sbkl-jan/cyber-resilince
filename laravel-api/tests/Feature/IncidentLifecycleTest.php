<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IncidentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function analyst(): User
    {
        $role = Role::create([
            'name' => 'Security Analyst',
            'description' => 'Investigates security incidents.',
        ]);
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_incident_lifecycle_supports_notes_timeline_and_resolution(): void
    {
        $analyst = $this->analyst();

        $created = $this->postJson('/api/incidents', [
            'title' => 'Repeated authentication compromise',
            'description' => 'Multiple suspicious login failures.',
            'severity' => 'high',
            'assigned_user_id' => $analyst->id,
        ]);

        $created->assertCreated()
            ->assertJsonPath('incident.status', 'open');
        $incidentId = $created->json('incident.id');

        $this->postJson('/api/incidents/'.$incidentId.'/notes', [
            'note' => 'Reviewing authentication logs and affected accounts.',
        ])->assertCreated();

        $this->postJson('/api/incidents/'.$incidentId.'/transition', [
            'status' => 'investigating',
        ])->assertOk();

        $this->postJson('/api/incidents/'.$incidentId.'/transition', [
            'status' => 'contained',
            'remediation_steps' => 'Reset credentials and block the source address.',
        ])->assertOk();

        $resolved = $this->postJson('/api/incidents/'.$incidentId.'/transition', [
            'status' => 'resolved',
            'remediation_steps' => 'Reset credentials and block the source address.',
            'resolution_reason' => 'The affected accounts were secured and the source was blocked.',
        ]);

        $resolved->assertOk()
            ->assertJsonPath('incident.status', 'resolved')
            ->assertJsonPath('incident.remediation_steps', 'Reset credentials and block the source address.');

        $this->postJson('/api/incidents/'.$incidentId.'/notes', [
            'note' => 'This closed incident should not accept another note.',
        ])->assertUnprocessable();

        $this->postJson('/api/incidents/'.$incidentId.'/transition', [
            'status' => 'investigating',
        ])->assertUnprocessable();

        $this->getJson('/api/incidents/'.$incidentId)
            ->assertOk()
            ->assertJsonCount(1, 'incident.notes')
            ->assertJsonCount(5, 'incident.timeline');
    }

    public function test_closed_incident_cannot_be_reassigned(): void
    {
        $analyst = $this->analyst();

        $created = $this->postJson('/api/incidents', [
            'title' => 'False positive review',
            'severity' => 'low',
        ])->assertCreated();
        $incidentId = $created->json('incident.id');

        $this->postJson('/api/incidents/'.$incidentId.'/transition', [
            'status' => 'closed_as_false_positive',
            'resolution_reason' => 'Verified benign automated testing activity.',
        ])->assertUnprocessable();

        $this->patchJson('/api/incidents/'.$incidentId.'/assign', [
            'assigned_user_id' => $analyst->id,
        ])->assertOk();

        $this->postJson('/api/incidents/'.$incidentId.'/transition', [
            'status' => 'investigating',
        ])->assertOk();

        $this->postJson('/api/incidents/'.$incidentId.'/transition', [
            'status' => 'closed_as_false_positive',
            'resolution_reason' => 'Verified benign automated testing activity.',
        ])->assertOk()
            ->assertJsonPath('incident.status', 'closed_as_false_positive');

        $this->patchJson('/api/incidents/'.$incidentId.'/assign', [
            'assigned_user_id' => $analyst->id,
        ])->assertUnprocessable();
    }
}
