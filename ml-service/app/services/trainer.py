from pathlib import Path
from typing import Any

import joblib
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.impute import SimpleImputer
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder
from sklearn.tree import DecisionTreeClassifier

from app.config import settings
from app.services.evaluator import evaluate_model
from app.services.tree_extractor import CATEGORICAL_FEATURES, NUMERIC_FEATURES, find_leaf_keys


def _to_dataframe(rows: list[Any]) -> pd.DataFrame:
    records = [row.model_dump() if hasattr(row, "model_dump") else dict(row) for row in rows]
    return pd.DataFrame(records)


class CartTrainer:
    feature_columns = [*NUMERIC_FEATURES, *CATEGORICAL_FEATURES]
    target_column = "restock_label"

    def build_pipeline(
        self,
        max_depth: int | None,
        min_samples_split: int,
        criterion: str,
    ) -> Pipeline:
        numeric_pipeline = Pipeline([
            ("imputer", SimpleImputer(strategy="median")),
        ])
        categorical_pipeline = Pipeline([
            ("imputer", SimpleImputer(strategy="constant", fill_value="__unknown__")),
            ("onehot", OneHotEncoder(handle_unknown="ignore", sparse_output=False)),
        ])
        preprocessor = ColumnTransformer([
            ("num", numeric_pipeline, NUMERIC_FEATURES),
            ("cat", categorical_pipeline, CATEGORICAL_FEATURES),
        ])
        classifier = DecisionTreeClassifier(
            criterion=criterion,
            max_depth=max_depth,
            min_samples_split=min_samples_split,
            random_state=42,
        )

        return Pipeline([
            ("preprocess", preprocessor),
            ("tree", classifier),
        ])

    def train(
        self,
        train_rows: list[Any],
        test_rows: list[Any],
        model_version: str,
        batch_key: str,
        max_depth: int | None = None,
        min_samples_split: int = 2,
        criterion: str = "gini",
    ) -> tuple[dict[str, Any], dict[str, Any]]:
        train_frame = _to_dataframe(train_rows)
        test_frame = _to_dataframe(test_rows)

        x_train = train_frame[self.feature_columns]
        y_train = train_frame[self.target_column]
        x_test = test_frame[self.feature_columns]
        y_test = test_frame[self.target_column]

        pipeline = self.build_pipeline(max_depth, min_samples_split, criterion)
        pipeline.fit(x_train, y_train)

        classes = [str(value) for value in pipeline.named_steps["tree"].classes_]
        metrics = evaluate_model(pipeline, x_test, y_test, labels=classes)
        metrics["train_rows"] = len(train_frame)
        metrics["test_rows"] = len(test_frame)

        bundle = {
            "artifact_version": 1,
            "model_version": model_version,
            "batch_key": batch_key,
            "pipeline": pipeline,
            "classes": classes,
            "feature_columns": self.feature_columns,
            "metadata": {
                "algorithm": "cart_gini",
                "criterion": criterion,
                "max_depth": max_depth,
                "min_samples_split": min_samples_split,
                "train_rows": len(train_frame),
                "test_rows": len(test_frame),
                "artifact_path": str(self.artifact_path(model_version)),
            },
        }

        self.save(bundle, model_version)
        return bundle, metrics

    def save(self, bundle: dict[str, Any], model_version: str) -> Path:
        settings.artifact_dir.mkdir(parents=True, exist_ok=True)
        path = self.artifact_path(model_version)
        joblib.dump(bundle, path)
        return path

    def artifact_path(self, model_version: str) -> Path:
        return settings.artifact_path(model_version)

    @classmethod
    def load(cls, model_version: str) -> dict[str, Any] | None:
        path = settings.artifact_path(model_version)
        if not path.is_file():
            return None

        return joblib.load(path)

    def predict(self, bundle: dict[str, Any], rows: list[Any]) -> list[dict[str, Any]]:
        frame = _to_dataframe(rows)[bundle["feature_columns"]]
        pipeline = bundle["pipeline"]
        labels = pipeline.predict(frame)
        probabilities = pipeline.predict_proba(frame)
        leaf_keys = find_leaf_keys(pipeline, frame)

        results: list[dict[str, Any]] = []
        for label, probability_row, leaf_key in zip(labels, probabilities, leaf_keys):
            results.append({
                "predicted_label": str(label),
                "confidence": float(max(probability_row)),
                "matched_node_key": int(leaf_key),
                "matched_rule_id": None,
                "notes": None,
            })

        return results
