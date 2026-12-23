<?php

namespace App\Http\Controllers;

use App\Models\SecurityEvent;
use App\Services\EventIngestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventIngestionController extends Controller
{
    public function __construct(private readonly EventIngestionService $ingestion) {}

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validateEvent($request->all());
        $event = $this->ingestion->ingest(
            $payload,
            (int) $request->user()->id,
            $request->ip(),
        );

        return response()->json([
            'message' => 'Security event accepted',
            'event' => $event,
        ], 201);
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return response()->json(['message' => 'Unable to read the uploaded file'], 422);
        }

        $headers = fgetcsv($handle);
        $accepted = [];
        $rejected = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count($accepted) + count($rejected) >= 1000) {
                $rejected[] = ['row' => $rowNumber, 'errors' => ['Maximum import size is 1000 rows']];
                break;
            }

            if (! is_array($headers) || count($headers) !== count($row)) {
                $rejected[] = ['row' => $rowNumber, 'errors' => ['CSV column count does not match the header']];

                continue;
            }

            $payload = array_combine($headers, $row);
            $payload = array_filter($payload, fn ($value) => $value !== '');
            $validator = Validator::make($payload, $this->eventRules());

            if ($validator->fails()) {
                $rejected[] = ['row' => $rowNumber, 'errors' => $validator->errors()->all()];

                continue;
            }

            try {
                $accepted[] = $this->ingestion->ingest(
                    $validator->validated(),
                    (int) $request->user()->id,
                    $request->ip(),
                )->event_id;
            } catch (\Throwable $exception) {
                $rejected[] = ['row' => $rowNumber, 'errors' => ['Event could not be imported']];
            }
        }

        fclose($handle);

        return response()->json([
            'accepted' => count($accepted),
            'rejected' => count($rejected),
            'event_ids' => $accepted,
            'rejection_details' => $rejected,
        ], 200);
    }

    public function show(Request $request, SecurityEvent $event): JsonResponse
    {
        return response()->json([
            'event' => $event->load(['features', 'detectionResults', 'alerts']),
        ]);
    }

    private function validateEvent(array $payload): array
    {
        $prohibitedKeys = array_intersect(
            array_map('strtolower', array_keys($payload)),
            ['password', 'authorization', 'cookie', 'cookies', 'token', 'access_token', 'refresh_token', 'secret'],
        );

        if ($prohibitedKeys !== []) {
            throw ValidationException::withMessages([
                'payload' => ['Sensitive credentials are not accepted in top-level event fields'],
            ]);
        }

        return validator($payload, $this->eventRules())->validate();
    }

    private function eventRules(): array
    {
        return [
            'event_id' => ['nullable', 'uuid', 'unique:security_events,event_id'],
            'occurred_at' => ['required', 'date'],
            'source_identifier' => ['required', 'string', 'max:255'],
            'category' => [
                'required',
                'string',
                Rule::in([
                    'authentication',
                    'authorization',
                    'api_request',
                    'network_activity',
                    'application_security',
                    'brute_force',
                    'suspicious_input',
                    'system_audit',
                    'unknown',
                ]),
            ],
            'source_ip' => ['nullable', 'ip'],
            'description' => ['nullable', 'string', 'max:5000'],
            'request_metadata' => ['nullable', 'array', 'max:100'],
            'severity' => [
                'required',
                'string',
                Rule::in(['critical', 'high', 'medium', 'low', 'informational']),
            ],
        ];
    }
}
