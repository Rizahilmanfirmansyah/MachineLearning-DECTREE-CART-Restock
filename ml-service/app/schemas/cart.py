from typing import Any, Literal

from pydantic import BaseModel, Field, model_validator

MODEL_VERSION_PATTERN = r"^[A-Za-z0-9_.-]+$"
LABELS = Literal["restock_tinggi", "stok_aman", "kurangi_order"]


class TrainingRow(BaseModel):
    category_label: str = Field(min_length=1)
    weekly_sales_qty: float = Field(ge=0)
    remaining_stock: float = Field(ge=0)
    turnover_rate: float = Field(ge=0)
    demand_trend_pct: float
    margin_pct: float
    restock_label: LABELS


class PredictFeatures(BaseModel):
    category_label: str = Field(min_length=1)
    weekly_sales_qty: float = Field(ge=0)
    remaining_stock: float = Field(ge=0)
    turnover_rate: float = Field(ge=0)
    demand_trend_pct: float
    margin_pct: float


class TrainRequest(BaseModel):
    batch_key: str = Field(min_length=1)
    model_version: str = Field(min_length=1, pattern=MODEL_VERSION_PATTERN)
    criterion: Literal["gini"] = "gini"
    max_depth: int | None = Field(default=None, ge=1)
    min_samples_split: int | None = Field(default=None, ge=2)
    min_samples_leaf: int | None = Field(default=None, ge=1)
    train_rows: list[TrainingRow] = Field(min_length=1)
    test_rows: list[TrainingRow] = Field(min_length=1)

    @property
    def effective_min_samples_split(self) -> int:
        if self.min_samples_split is not None:
            return self.min_samples_split

        return max(2, self.min_samples_leaf or 2)


class PredictRequest(BaseModel):
    model_version: str = Field(min_length=1, pattern=MODEL_VERSION_PATTERN)
    features: PredictFeatures | None = None
    rows: list[PredictFeatures] | None = None

    @model_validator(mode="after")
    def require_payload(self) -> "PredictRequest":
        if self.features is None and not self.rows:
            raise ValueError("Either features or rows must be provided.")

        return self


class PredictionResult(BaseModel):
    predicted_label: LABELS
    confidence: float = Field(ge=0, le=1)
    matched_node_key: int
    matched_rule_id: int | None = None
    notes: str | None = None


class TrainResponse(BaseModel):
    model_version: str
    model: dict[str, Any]
    metrics: dict[str, Any]
    tree_nodes: list[dict[str, Any]]
    rules: list[dict[str, Any]]
    request_id: str | None = None


class SinglePredictResponse(BaseModel):
    model_version: str
    prediction: PredictionResult
    matched_node_key: int
    confidence: float
    request_id: str | None = None


class BatchPredictResponse(BaseModel):
    model_version: str
    predictions: list[PredictionResult]
    request_id: str | None = None


class HealthResponse(BaseModel):
    status: str
    api_key_configured: bool
    artifact_dir: str
    artifact_count: int


__all__ = [
    "BatchPredictResponse",
    "HealthResponse",
    "PredictFeatures",
    "PredictRequest",
    "PredictionResult",
    "SinglePredictResponse",
    "TrainRequest",
    "TrainResponse",
    "TrainingRow",
]
