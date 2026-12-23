<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\DetectionResult;
use App\Models\SecurityEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventIngestionService
{
    private const SENSITIVE_KEYS = [
        'password',
        'authorization',
        'cookie',
        'cookies',
        'token',
        'access_token',
        'refresh_token',
        'secret',
    ];

    public function ingest(array $payload, int $userId, ?string $ipAddress = null): SecurityEvent
    {
        $normalized = $this->normalize($payload);

        return DB::transaction(function () use ($normalized, $userId, $ipAddress) {
            $event = SecurityEvent::create($normalized);

            $event->features()->create([
                'feature_values' => $this->extractFeatures($normalized),
                'feature_schema_version' => 'v1',
            ]);

            $ruleResult = $this->applyRules($normalized);
            $mlResult = app(RiskScoringService::class)->score(
                $event,
                $ruleResult,
                $normalized,
            );
            DetectionResult::create([
                'security_event_id' => $event->id,
                'detection_source' => 'rule',
                'classification' => $ruleResult['classification'],
                'anomaly_score' => $ruleResult['risk_score'] / 100,
                'confidence' => $ruleResult['confidence'],
                'explanation' => ['matched_rules' => $ruleResult['matched_rules']],
                'detected_at' => now(),
            ]);

            if ($mlResult['ml_result'] !== null) {
                DetectionResult::create([
                    'security_event_id' => $event->id,
                    'detection_source' => 'isolation_forest',
                    'classification' => $mlResult['ml_result']['classification'],
                    'anomaly_score' => $mlResult['ml_result']['anomaly_score'],
                    'confidence' => null,
                    'explanation' => $mlResult['ml_result']['explanation'] ?? [],
                    'detected_at' => now(),
                ]);
            }

            if ($mlResult['risk_score'] >= 60) {
                Alert::create([
                    'security_event_id' => $event->id,
                    'title' => 'Security event detected: '.$event->category,
                    'description' => 'Combined rule and ML risk assessment requires analyst review.',
                    'severity' => $event->severity,
                    'risk_score' => $mlResult['risk_score'],
                    'status' => 'new',
                ]);
            }

            $event->update(['processing_status' => 'processed']);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'security_event.ingested',
                'entity_type' => SecurityEvent::class,
                'entity_id' => $event->id,
                'changes' => ['event_id' => $event->event_id, 'processing_status' => 'processed'],
                'ip_address' => $ipAddress,
                'created_at' => now(),
            ]);

            return $event->load(['features', 'detectionResults', 'alerts']);
        });
    }

    private function normalize(array $payload): array
    {
        $severity = strtolower((string) ($payload['severity'] ?? 'low'));
        $category = strtolower((string) ($payload['category'] ?? 'unknown'));

        return [
            'event_id' => (string) ($payload['event_id'] ?? Str::uuid()),
            'occurred_at' => $payload['occurred_at'] ?? now(),
            'source_identifier' => trim((string) ($payload['source_identifier'] ?? 'unknown')),
            'category' => $category,
            'source_ip' => isset($payload['source_ip']) ? trim((string) $payload['source_ip']) : null,
            'description' => isset($payload['description']) ? substr(trim((string) $payload['description']), 0, 5000) : null,
            'request_metadata' => $this->redact($payload['request_metadata'] ?? []),
            'severity' => $severity,
            'processing_status' => 'received',
        ];
    }

    private function redact(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $redacted = [];
        foreach ($value as $key => $child) {
            $normalizedKey = strtolower(str_replace(['-', ' '], '_', (string) $key));
            $redacted[$key] = in_array($normalizedKey, self::SENSITIVE_KEYS, true)
                ? '[REDACTED]'
                : $this->redact($child);
        }

        return $redacted;
    }

    private function extractFeatures(array $event): array
    {
        $metadata = $event['request_metadata'] ?? [];

        return [
            'category' => $event['category'],
            'severity' => $event['severity'],
            'source_ip_present' => $event['source_ip'] !== null,
            'metadata_field_count' => is_array($metadata) ? count($metadata) : 0,
            'description_length' => strlen((string) $event['description']),
        ];
    }

    private function applyRules(array $event): array
    {
        $matchedRules = [];
        $riskScore = 10;

        $categoryRules = [
            'brute_force' => 55,
            'suspicious_input' => 50,
            'authentication' => 35,
            'authorization' => 45,
            'application_security' => 50,
            'network_activity' => 30,
        ];

        if (isset($categoryRules[$event['category']])) {
            $matchedRules[] = 'category_'.$event['category'];
            $riskScore = max($riskScore, $categoryRules[$event['category']]);
        }

        $severityRules = [
            'informational' => 5,
            'low' => 10,
            'medium' => 20,
            'high' => 35,
            'critical' => 50,
        ];
        $riskScore += $severityRules[$event['severity']] ?? 10;
        $riskScore = min(100, $riskScore);

        $description = strtolower((string) $event['description']);
        if (str_contains($description, 'failed login') || str_contains($description, 'authentication failed')) {
            $matchedRules[] = 'failed_authentication';
            $riskScore = min(100, $riskScore + 15);
        }

        return [
            'risk_score' => $riskScore,
            'classification' => $riskScore >= 60 ? 'suspicious' : 'normal',
            'confidence' => 0.75,
            'matched_rules' => $matchedRules,
        ];
    }
}
