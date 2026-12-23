import time
from pathlib import Path
from typing import Any

import joblib
import pandas as pd

from app.preprocessing.features import (
    NUMERIC_COLUMNS,
    build_preprocessor,
    validate_feature_rows,
)


class IsolationForestService:
    def __init__(self, artifact_path: str | Path | None = None) -> None:
        self.artifact_path = Path(
            artifact_path or Path(__file__).resolve().parents[2] / "data" / "isolation_forest.joblib"
        )
        self.pipeline: object | None = None
        self.model_metadata: dict[str, Any] = {}
        self._load()

    def _load(self) -> None:
        if not self.artifact_path.exists():
            return

        artifact = joblib.load(self.artifact_path)
        self.pipeline = artifact["pipeline"]
        self.model_metadata = artifact["metadata"]

    def status(self) -> dict[str, object]:
        return {
            "model_loaded": self.pipeline is not None,
            "model_name": self.model_metadata.get("name", "not-trained"),
            "algorithm": "isolation_forest",
            "message": (
                "Isolation Forest artifact is loaded."
                if self.pipeline is not None
                else "No trained model is available yet."
            ),
            "evaluation_metrics": self.model_metadata.get("evaluation_metrics"),
        }

    def predict(self, features: dict[str, object], event_id: str | None = None) -> dict[str, object]:
        if self.pipeline is None:
            raise ValueError("No trained model is available")

        rows = validate_feature_rows([features])
        frame = pd.DataFrame(rows)
        started = time.perf_counter()
        predictions = self.pipeline.predict(frame)
        decision_scores = self.pipeline.decision_function(frame)
        inference_latency_ms = (time.perf_counter() - started) * 1000

        is_anomaly = bool(predictions[0] == -1)
        anomaly_score = round(float(max(0.0, min(1.0, -decision_scores[0]))), 6)

        return {
            "event_id": event_id,
            "classification": "anomaly" if is_anomaly else "normal",
            "anomaly_score": anomaly_score,
            "model_name": self.model_metadata.get("name", "isolation_forest"),
            "inference_latency_ms": round(inference_latency_ms, 6),
            "explanation": {
                "source": "isolation_forest",
                "feature_schema_version": "v1",
                "numeric_fields": NUMERIC_COLUMNS,
            },
        }
