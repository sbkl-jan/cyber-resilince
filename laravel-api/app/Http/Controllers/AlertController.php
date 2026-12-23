<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlertController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $alerts = Alert::query()
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('severity'), fn ($query, $severity) => $query->where('severity', $severity))
            ->orderByDesc('created_at')
            ->paginate((int) min(max($request->integer('per_page', 25), 1), 100));

        return response()->json($alerts);
    }

    public function assign(Request $request, Alert $alert): JsonResponse
    {
        $validated = $request->validate([
            'assigned_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        if (! in_array($alert->status, ['new', 'investigating'], true)) {
            return response()->json(['message' => 'Closed alerts cannot be reassigned'], 422);
        }

        $alert->update($validated);
        $this->audit($request, $alert, 'alert.assigned', ['assigned_user_id' => $validated['assigned_user_id']]);

        return response()->json(['alert' => $alert->fresh()]);
    }

    public function investigate(Request $request, Alert $alert): JsonResponse
    {
        if ($alert->status !== 'new') {
            return response()->json(['message' => 'Only new alerts may begin investigation'], 422);
        }

        $alert->update(['status' => 'investigating']);
        $this->audit($request, $alert, 'alert.investigation_started', ['status' => 'investigating']);

        return response()->json(['alert' => $alert->fresh()]);
    }

    public function resolve(Request $request, Alert $alert): JsonResponse
    {
        $validated = $request->validate([
            'resolution_reason' => ['required', 'string', 'min:10', 'max:5000'],
            'status' => ['required', Rule::in(['resolved', 'false_positive'])],
        ]);

        if (! in_array($alert->status, ['new', 'investigating'], true)) {
            return response()->json(['message' => 'Closed alerts cannot be changed'], 422);
        }

        $now = now();
        $alert->update([
            'status' => $validated['status'],
            'resolution_reason' => $validated['resolution_reason'],
            'resolved_at' => $now,
            'closed_at' => $now,
        ]);
        $this->audit($request, $alert, 'alert.resolved', [
            'status' => $validated['status'],
            'resolution_reason' => $validated['resolution_reason'],
        ]);

        return response()->json(['alert' => $alert->fresh()]);
    }

    private function audit(Request $request, Alert $alert, string $action, array $changes): void
    {
        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'entity_type' => Alert::class,
            'entity_id' => $alert->id,
            'changes' => $changes,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
