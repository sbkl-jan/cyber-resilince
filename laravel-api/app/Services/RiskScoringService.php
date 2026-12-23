<?php

namespace App\Services;

use App\Models\SecurityEvent;
use Illuminate\Support\Facades\Http;

class RiskScoringService
{
    public function score(
        SecurityEvent $event,
        array $ruleResult,
        array $normalized,
    ): array {
        $mlResult = $this->queryIsolationForest($event);
        $ruleScore = (int) $ruleResult['risk_score'];
        $mlScore = $mlResult === null ? 0 : (int) round(((float) $mlResult['anomaly_score']) * 100);
        $riskScore = min(100, $ruleScore + (int) round($mlScore * 0.35));

        $severityBoost = match ($normalized['severity']) {
            'critical' => 10,
            'high' => 5,
            default => 0,
        };
        $riskScore = min(100, $riskScore + $severityBoost);

        return [
            'risk_score' => $riskScore,
            'rule_score' => $ruleScore,
            'ml_score' => $mlScore,
            'severity_boost' => $severityBoost,
            'ml_result' => $mlResult,
            'classification' => $riskScore >= 60 ? 'suspicious' : 'normal',
        ];
    }

    private function queryIsolationForest(SecurityEvent $event): ?array
    {
        $baseUrl = rtrim((string) config('services.ml.url', 'http://127.0.0.1:8001'), '/');

        try {
            $response = Http::timeout(3)->post($baseUrl.'/inference', [
                'event_id' => $event->event_id,
                'features' => $event->features->feature_values,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $body = $response->json();
            if (! is_array($body) || ! isset($body['classification'], $body['anomaly_score'])) {
                return null;
            }

            return $body;
        } catch (\Throwable) {
            return null;
        }
    }
}
