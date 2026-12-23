# ML Engine

## Isolation Forest Baseline

The initial model is an Isolation Forest trained on reproducible synthetic
normal/anomaly feature rows. This baseline is not intended to prove real-world
attack detection quality.

### Training

```powershell
Set-Location ml-service
.\\.venv\\Scripts\\python.exe -m app.training.train_isolation_forest
```

The training run uses:

- Seed: `42`
- Train rows: `750`
- Test rows: `250`
- Stratified train/test separation
- Serialized artifact:
  `ml-service/data/isolation_forest.joblib`
- Machine-readable report:
  `ml-service/data/isolation_forest_metrics.json`

### Evaluation

| Metric | Value |
|---|---:|
| Precision | 0.980392 |
| Recall | 1.000000 |
| F1 | 0.990099 |
| False-positive rate | 0.005000 |

Confusion matrix: TN `199`, FP `1`, FN `0`, TP `50`.

## Feature Schema `v1`

| Field | Type | Constraint |
|---|---|---|
| category | string | Non-empty |
| severity | string | Non-empty |
| source_ip_present | boolean | Required |
| metadata_field_count | integer | 0–100 |
| description_length | integer | 0–5000 |

## Inference

```http
POST /inference
Content-Type: application/json

{
  "event_id": "5de8fd44-0f30-4f0e-a892-8c9b7b7f8f0f",
  "features": {
    "category": "authentication",
    "severity": "medium",
    "source_ip_present": true,
    "metadata_field_count": 3,
    "description_length": 120
  }
}
```

An inference result is an anomaly indicator, not proof of compromise.
