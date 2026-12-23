import json
from pathlib import Path
from typing import Any

import joblib
import numpy as np
import pandas as pd
from sklearn.ensemble import IsolationForest
from sklearn.metrics import (
    confusion_matrix,
    precision_recall_fscore_support,
)
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline

from app.preprocessing.features import build_preprocessor, validate_feature_rows


def build_training_data(seed: int = 42) -> tuple[pd.DataFrame, np.ndarray]:
    rng = np.random.default_rng(seed)
    normal_count = 800
    anomaly_count = 200

    normal_rows = [
        {
            "category": "authentication",
            "severity": rng.choice(["informational", "low", "medium"]),
            "source_ip_present": bool(rng.integers(0, 2)),
            "metadata_field_count": int(rng.integers(1, 8)),
            "description_length": int(rng.integers(20, 500)),
        }
        for _ in range(normal_count)
    ]
    anomaly_rows = [
        {
            "category": rng.choice(
                ["brute_force", "suspicious_input", "application_security"]
            ),
            "severity": rng.choice(["high", "critical"]),
            "source_ip_present": True,
            "metadata_field_count": int(rng.integers(8, 40)),
            "description_length": int(rng.integers(500, 5000)),
        }
        for _ in range(anomaly_count)
    ]

    rows = validate_feature_rows(normal_rows + anomaly_rows)
    labels = np.concatenate(
        [np.zeros(normal_count, dtype=int), np.ones(anomaly_count, dtype=int)]
    )
    return pd.DataFrame(rows), labels


def train(output_path: str | Path | None = None, seed: int = 42) -> dict[str, Any]:
    features, labels = build_training_data(seed)
    train_features, test_features, train_labels, test_labels = train_test_split(
        features,
        labels,
        test_size=0.25,
        random_state=seed,
        stratify=labels,
    )

    pipeline = Pipeline(
        [
            ("preprocess", build_preprocessor()),
            (
                "model",
                IsolationForest(
                    n_estimators=200,
                    contamination=max(float(labels.mean()), 0.01),
                    random_state=seed,
                ),
            ),
        ]
    )
    pipeline.fit(train_features)

    test_predictions = pipeline.predict(test_features)
    predicted_anomalies = (test_predictions == -1).astype(int)
    precision, recall, f1, _ = precision_recall_fscore_support(
        test_labels,
        predicted_anomalies,
        average="binary",
        zero_division=0,
    )

    tn, fp, fn, tp = confusion_matrix(
        test_labels,
        predicted_anomalies,
        labels=[0, 1],
    ).ravel()
    false_positive_rate = fp / (fp + tn) if fp + tn else 0.0

    metadata = {
        "name": "isolation_forest_v1",
        "algorithm": "IsolationForest",
        "seed": seed,
        "train_rows": len(train_features),
        "test_rows": len(test_features),
        "evaluation_metrics": {
            "precision": round(float(precision), 6),
            "recall": round(float(recall), 6),
            "f1_score": round(float(f1), 6),
            "false_positive_rate": round(float(false_positive_rate), 6),
            "confusion_matrix": {
                "tn": int(tn),
                "fp": int(fp),
                "fn": int(fn),
                "tp": int(tp),
            },
        },
    }

    artifact_path = Path(output_path or Path(__file__).resolve().parents[2] / "data" / "isolation_forest.joblib")
    artifact_path.parent.mkdir(parents=True, exist_ok=True)
    joblib.dump({"pipeline": pipeline, "metadata": metadata}, artifact_path)

    report_path = artifact_path.parent / "isolation_forest_metrics.json"
    report_path.write_text(json.dumps(metadata, indent=2), encoding="utf-8")
    return metadata


if __name__ == "__main__":
    print(json.dumps(train(), indent=2))
