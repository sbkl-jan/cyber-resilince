from fastapi.testclient import TestClient

from app.main import app


client = TestClient(app)


def valid_features() -> dict[str, object]:
    return {
        "category": "authentication",
        "severity": "medium",
        "source_ip_present": True,
        "metadata_field_count": 3,
        "description_length": 120,
    }


def test_inference_rejects_malformed_metadata() -> None:
    response = client.post(
        "/inference",
        json={
            "features": {
                **valid_features(),
                "metadata_field_count": -1,
            }
        },
    )

    assert response.status_code == 422


def test_inference_rejects_missing_fields() -> None:
    response = client.post(
        "/inference",
        json={"features": {"category": "authentication"}},
    )

    assert response.status_code == 422


def test_inference_returns_valid_result_shape() -> None:
    response = client.post(
        "/inference",
        json={
            "features": valid_features(),
            "event_id": "5de8fd44-0f30-4f0e-a892-8c9b7b7f8f0f",
        },
    )

    assert response.status_code == 200
    body = response.json()
    assert body["classification"] in {"normal", "anomaly"}
    assert 0.0 <= body["anomaly_score"] <= 1.0
    assert body["inference_latency_ms"] >= 0.0
