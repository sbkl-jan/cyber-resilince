# Architecture

## Runtime Components

```mermaid
flowchart LR
    Browser[React Analyst Interface] -->|Bearer token| Laravel[Laravel API]
    Client[Authorized Ingestion Client] -->|Sanctum bearer token| Laravel
    Laravel -->|MySQL| Database[(MySQL 8)]
    Laravel -->|HTTP feature vector| ML[FastAPI ML Service]
    ML --> Artifact[Isolation Forest artifact]
```

## Trust Boundaries

- Laravel owns authentication, authorization, persistence, workflows, and audit records.
- The ML service only receives feature vectors and model parameters; it has no database or ingestion access.
- The React interface is not a security authority and cannot bypass Laravel role checks.
- MySQL is not publicly required outside the container network.

## Canonical Roles

| Role | Scope |
|---|---|
| Administrator | Platform, user, model, and audit access |
| Security Analyst | Event, alert, incident, and report workflows |
| Ingestion Client | Machine-to-machine event submission |

## Processing Flow

1. Validate and normalize an event.
2. Reject top-level credentials and redact sensitive nested metadata.
3. Extract a versioned feature vector.
4. Apply deterministic rule detection.
5. Request Isolation Forest inference when the ML service is available.
6. Combine rule and ML risk scores.
7. Create an alert at the configured threshold.
8. Record detections and audit mutations.
