# API Guide

All protected endpoints use a Sanctum bearer token:

```http
Authorization: Bearer <token>
```

## Authentication

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/auth/login` | Exchange credentials for a bearer token |
| GET | `/api/auth/me` | Return the authenticated user and roles |
| POST | `/api/auth/logout` | Revoke the current access token |

## Events

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/events` | Submit one security event |
| POST | `/api/events/import/csv` | Upload a CSV containing event records |
| GET | `/api/events/{event}` | Retrieve event features and detections |
| GET | `/api/events` | Paginate recent events |

Example event:

```json
{
  "occurred_at": "2026-12-23T09:00:00Z",
  "source_identifier": "api-gateway-01",
  "category": "brute_force",
  "source_ip": "192.0.2.10",
  "description": "Repeated failed login attempt",
  "severity": "high",
  "request_metadata": {
    "method": "POST"
  }
}
```

## Alerts

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/alerts` | List and filter alerts |
| PATCH | `/api/alerts/{alert}/assign` | Assign an analyst |
| POST | `/api/alerts/{alert}/investigate` | Begin investigation |
| POST | `/api/alerts/{alert}/resolve` | Resolve or mark false positive |

## Incidents

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/incidents` | List incidents |
| POST | `/api/incidents` | Create an incident |
| GET | `/api/incidents/{incident}` | Retrieve incident details |
| PATCH | `/api/incidents/{incident}/assign` | Assign an analyst |
| POST | `/api/incidents/{incident}/transition` | Change lifecycle status |
| POST | `/api/incidents/{incident}/notes` | Add an investigation note |

## Dashboard

`GET /api/dashboard` returns database-derived totals, severity distributions,
resolution statistics, recent events, recent incidents, model status, and
service health values.
