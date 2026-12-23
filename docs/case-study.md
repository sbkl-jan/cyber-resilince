# Portfolio Case Study

## Project

AI-Driven Cyber Resilience Platform

## Problem

Security teams need a controlled workflow that turns authorized telemetry into
auditable alerts and incident investigations without presenting model output as
proof of compromise.

## Solution

The platform combines:

- Laravel authentication and role-based authorization
- MySQL event and workflow persistence
- Deterministic rule detection
- Isolation Forest anomaly detection
- React operational dashboards
- Dockerized service deployment

## Engineering Decisions

- Laravel remains the data and workflow authority.
- The ML service is isolated from the database and ingestion boundary.
- Sensitive event metadata is redacted before persistence.
- Closed alerts and incidents cannot be silently reopened or reassigned.
- Every risk score and dashboard metric is traceable to application records.
- Random Forest is not enabled until verified labeled data exists.

## Verification

The implementation currently has:

- 18 Laravel tests with 81 assertions
- 5 ML tests
- Passing Laravel formatting
- Passing React lint
- Passing React production build
- Healthy Docker containers for MySQL, Laravel, ML, and frontend
- Verified Dockerized MySQL schema with 22 application tables
- Completed live Docker smoke test: login, dashboard, event ingestion, redaction,
  ML model status, and logout all passed

## Portfolio Media

![Login screen](media/login-screen.png)

![Dashboard screen](media/dashboard-screen.png)

[Watch the dashboard demo](media/cyber-resilience-dashboard-demo.webm)

[View the recording script](media/portfolio-demo.js)

## Limitations

- Synthetic training data is used for the initial model baseline.
- Production secrets, hosting TLS, backups, and external observability require
  deployment-specific configuration.
- The frontend can be extended with dedicated events, alerts, and incidents
  management pages beyond the current overview.
