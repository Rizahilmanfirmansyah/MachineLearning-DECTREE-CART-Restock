from fastapi import FastAPI

from app.api.v1.cart import router as cart_router
from app.config import settings
from app.schemas.cart import HealthResponse

app = FastAPI(title="CART ML Service", version="1.0.0")
app.include_router(cart_router)


@app.get("/health", response_model=HealthResponse)
def health() -> HealthResponse:
    artifact_count = len(list(settings.artifact_dir.glob("*.joblib"))) if settings.artifact_dir.exists() else 0

    return HealthResponse(
        status="ok",
        api_key_configured=bool(settings.cart_ml_api_key),
        artifact_dir=str(settings.artifact_dir),
        artifact_count=artifact_count,
    )
