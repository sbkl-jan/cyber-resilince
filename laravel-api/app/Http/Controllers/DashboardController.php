<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\DetectionResult;
use App\Models\Incident;
use App\Models\SecurityEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $eventsBySeverity = SecurityEvent::query()
            ->select('severity', DB::raw('COUNT(*) as total'))
            ->groupBy('severity')
            ->pluck('total', 'severity');

        $alertsBySeverity = Alert::query()
            ->select('severity', DB::raw('COUNT(*) as total'))
            ->groupBy('severity')
            ->pluck('total', 'severity');

        $alertResolution = Alert::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentEvents = SecurityEvent::query()
            ->with(['detectionResults', 'alerts'])
            ->latest('occurred_at')
            ->limit(8)
            ->get();

        $recentIncidents = Incident::query()
            ->with(['assignee'])
            ->latest('created_at')
            ->limit(6)
            ->get();

        $anomalies = DetectionResult::query()
            ->where('classification', 'anomaly')
            ->orWhere('classification', 'suspicious')
            ->count();

        return response()->json([
            'metrics' => [
                'total_events' => SecurityEvent::count(),
                'detected_anomalies' => $anomalies,
                'open_alerts' => Alert::whereIn('status', ['new', 'investigating'])->count(),
                'open_incidents' => Incident::whereNotIn('status', ['resolved', 'closed_as_false_positive'])->count(),
            ],
            'event_severity' => $eventsBySeverity,
            'alert_severity' => $alertsBySeverity,
            'alert_resolution' => $alertResolution,
            'recent_events' => $recentEvents,
            'recent_incidents' => $recentIncidents,
            'model_status' => [
                'name' => 'isolation_forest_v1',
                'status' => 'trained',
            ],
            'system_health' => [
                'api' => 'healthy',
                'database' => 'connected',
                'ml_service' => 'configured',
            ],
        ]);
    }

    public function events(): JsonResponse
    {
        $events = SecurityEvent::query()
            ->with(['detectionResults', 'alerts'])
            ->latest('occurred_at')
            ->paginate((int) request()->integer('per_page', 25));

        return response()->json($events);
    }
}
