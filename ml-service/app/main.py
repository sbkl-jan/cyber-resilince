from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

from app.models.isolation_forest import IsolationForestService

app = FastAPI(
    title="Cyber Resilience ML Service",
    version="0.1.0",
)

model_service = IsolationForestService()


class FeatureVector(BaseModel):
    category: str = Field(min_length=1, max_length=50)
    severity: str = Field(min_length=1, max_length=20)
    source_ip_present: bool
    metadata_field_count: int = Field(ge=0, le=100)
    description_length: int = Field(ge=0, le=5000)


class InferenceRequest(BaseModel):
    features: FeatureVector
    event_id: str | None = None


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok", "service": "ml"}


@app.get("/model/status")
def model_status() -> dict[str, object]:
    return model_service.status()


@app.post("/inference")
def inference(request: InferenceRequest) -> dict[str, object]:
    try:
        return model_service.predict(request.features.model_dump(), request.event_id)
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
