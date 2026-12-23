<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Incident;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IncidentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $incidents = Incident::query()
            ->with(['assignee', 'alerts'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('severity'), fn ($query, $severity) => $query->where('severity', $severity))
            ->orderByDesc('created_at')
            ->paginate((int) min(max($request->integer('per_page', 25), 1), 100));

        return response()->json($incidents);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'severity' => ['required', Rule::in(['critical', 'high', 'medium', 'low', 'informational'])],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'alert_ids' => ['nullable', 'array', 'max:100'],
            'alert_ids.*' => ['integer', 'exists:alerts,id'],
        ]);

        $incident = DB::transaction(function () use ($request, $validated) {
            $incident = Incident::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'severity' => $validated['severity'],
                'assigned_user_id' => $validated['assigned_user_id'] ?? null,
                'status' => 'open',
            ]);

            if (! empty($validated['alert_ids'])) {
                $incident->alerts()->sync($validated['alert_ids']);
            }

            $this->addTimeline($incident, $request, 'incident_created', 'Incident created', [
                'status' => 'open',
            ]);
            $this->audit($request, $incident, 'incident.created', [
                'status' => 'open',
                'severity' => $incident->severity,
            ]);

            return $incident;
        });

        return response()->json([
            'incident' => $incident->load(['assignee', 'alerts', 'timeline', 'notes']),
        ], 201);
    }

    public function show(Incident $incident): JsonResponse
    {
        return response()->json([
            'incident' => $incident->load(['assignee', 'alerts', 'timeline', 'notes.user']),
        ]);
    }

    public function transition(Request $request, Incident $incident): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                'investigating',
                'contained',
                'resolved',
                'closed_as_false_positive',
            ])],
            'remediation_steps' => ['nullable', 'string', 'max:10000'],
            'resolution_reason' => ['required_if:status,resolved,closed_as_false_positive', 'nullable', 'string', 'min:10', 'max:5000'],
        ]);

        if (in_array($incident->status, ['resolved', 'closed_as_false_positive'], true)) {
            return response()->json(['message' => 'Closed incidents cannot be reopened'], 422);
        }

        $allowed = match ($incident->status) {
            'open' => ['investigating', 'contained'],
            'investigating' => ['contained', 'resolved', 'closed_as_false_positive'],
            'contained' => ['resolved', 'closed_as_false_positive'],
            default => [],
        };

        if (! in_array($validated['status'], $allowed, true)) {
            return response()->json([
                'message' => 'Invalid incident status transition',
            ], 422);
        }

        if (in_array($validated['status'], ['resolved', 'closed_as_false_positive'], true)) {
            $validated['remediation_steps'] = $validated['remediation_steps'] ?? $incident->remediation_steps;
            $validated['resolved_at'] = now();
        }

        $oldStatus = $incident->status;
        $incident->update([
            'status' => $validated['status'],
            'remediation_steps' => $validated['remediation_steps'] ?? $incident->remediation_steps,
            'resolved_at' => $validated['resolved_at'] ?? $incident->resolved_at,
        ]);

        $details = $validated['resolution_reason'] ?? 'Incident status changed';
        $this->addTimeline($incident, $request, 'incident_status_changed', $details, [
            'from' => $oldStatus,
            'to' => $validated['status'],
        ]);
        $this->audit($request, $incident, 'incident.status_changed', [
            'from' => $oldStatus,
            'to' => $validated['status'],
        ]);

        return response()->json([
            'incident' => $incident->fresh(['assignee', 'alerts', 'timeline', 'notes']),
        ]);
    }

    public function assign(Request $request, Incident $incident): JsonResponse
    {
        $validated = $request->validate([
            'assigned_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        if (in_array($incident->status, ['resolved', 'closed_as_false_positive'], true)) {
            return response()->json(['message' => 'Closed incidents cannot be reassigned'], 422);
        }

        $incident->update($validated);
        $this->addTimeline($incident, $request, 'incident_assigned', 'Incident analyst assignment changed', [
            'assigned_user_id' => $validated['assigned_user_id'],
        ]);
        $this->audit($request, $incident, 'incident.assigned', $validated);

        return response()->json(['incident' => $incident->fresh()]);
    }

    public function addNote(Request $request, Incident $incident): JsonResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:5000'],
        ]);

        if (in_array($incident->status, ['resolved', 'closed_as_false_positive'], true)) {
            return response()->json(['message' => 'Closed incidents cannot receive new notes'], 422);
        }

        $note = $incident->notes()->create([
            'user_id' => $request->user()->id,
            'note' => $validated['note'],
        ]);
        $this->addTimeline($incident, $request, 'investigation_note_added', 'Investigation note added', [
            'incident_note_id' => $note->id,
        ]);
        $this->audit($request, $incident, 'incident.note_added', ['incident_note_id' => $note->id]);

        return response()->json(['note' => $note->load('user')], 201);
    }

    private function addTimeline(
        Incident $incident,
        Request $request,
        string $action,
        string $details,
        array $changes,
    ): void {
        $incident->timeline()->create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'details' => $details,
            'changes' => $changes,
        ]);
    }

    private function audit(Request $request, Incident $incident, string $action, array $changes): void
    {
        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'entity_type' => Incident::class,
            'entity_id' => $incident->id,
            'changes' => $changes,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
