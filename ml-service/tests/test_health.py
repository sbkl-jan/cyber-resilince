from fastapi.testclient import TestClient

from app.main import app


client = TestClient(app)


def test_health_endpoint() -> None:
    response = client.get("/health")

    assert response.status_code == 200
    assert response.json() == {"status": "ok", "service": "ml"}


def test_model_status_endpoint() -> None:
    response = client.get("/model/status")

    assert response.status_code == 200
    assert response.json()["model_loaded"] is False
