import hmac
from typing import Any

from fastapi import APIRouter, Depends, Header, HTTPException, status

from app.config import settings
from app.schemas.cart import (
    BatchPredictResponse,
    PredictRequest,
    PredictionResult,
    SinglePredictResponse,
    TrainRequest,
    TrainResponse,
)
from app.services.trainer import CartTrainer
from app.services.tree_extractor import extract_tree

def verify_api_key(x_api_key: str | None = Header(default=None, alias="X-API-Key")) -> None:
    expected = settings.cart_ml_api_key
    presented = x_api_key or ""
    if not expected or not hmac.compare_digest(presented, expected):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Invalid or missing X-API-Key",
            headers={"WWW-Authenticate": "ApiKey"},
        )


router = APIRouter(
    prefix="/api/v1/cart",
    tags=["cart"],
    dependencies=[Depends(verify_api_key)],
)


@router.post("/train", response_model=TrainResponse)
def train(
    request: TrainRequest,
    x_request_id: str | None = Header(default=None, alias="X-Request-Id"),
) -> TrainResponse:
    trainer = CartTrainer()
    try:
        bundle, metrics = trainer.train(
            train_rows=request.train_rows,
            test_rows=request.test_rows,
            model_version=request.model_version,
            batch_key=request.batch_key,
            max_depth=request.max_depth,
            min_samples_split=request.effective_min_samples_split,
            criterion=request.criterion,
        )
        nodes, rules = extract_tree(bundle["pipeline"])
    except HTTPException:
        raise
    except Exception as exc:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Training failed: {type(exc).__name__}",
        ) from exc

    return TrainResponse(
        model_version=request.model_version,
        model=bundle["metadata"],
        metrics=metrics,
        tree_nodes=nodes,
        rules=rules,
        request_id=x_request_id,
    )


@router.post("/predict", response_model=SinglePredictResponse | BatchPredictResponse)
def predict(
    request: PredictRequest,
    x_request_id: str | None = Header(default=None, alias="X-Request-Id"),
) -> SinglePredictResponse | BatchPredictResponse:
    bundle = CartTrainer.load(request.model_version)
    if bundle is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail=f"Unknown model_version: {request.model_version}",
        )

    rows: list[Any] = request.rows if request.rows is not None else [request.features]
    try:
        results = CartTrainer().predict(bundle, rows)
    except Exception as exc:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Prediction failed: {type(exc).__name__}",
        ) from exc

    if request.rows is None:
        result: dict[str, Any] = results[0]
        prediction = PredictionResult(**result)
        return SinglePredictResponse(
            model_version=request.model_version,
            prediction=prediction,
            matched_node_key=prediction.matched_node_key,
            confidence=prediction.confidence,
            request_id=x_request_id,
        )

    return BatchPredictResponse(
        model_version=request.model_version,
        predictions=[PredictionResult(**result) for result in results],
        request_id=x_request_id,
    )
