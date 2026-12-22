from fastapi import FastAPI

app = FastAPI(
    title="Cyber Resilience ML Service",
    version="0.1.0",
)


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok", "service": "ml"}


@app.get("/model/status")
def model_status() -> dict[str, str | bool]:
    return {
        "model_loaded": False,
        "model_name": "not-trained",
        "message": "No trained model is available yet.",
    }
