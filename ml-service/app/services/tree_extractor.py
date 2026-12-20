from typing import Any

import numpy as np
from sklearn.pipeline import Pipeline

NUMERIC_FEATURES = [
    "weekly_sales_qty",
    "remaining_stock",
    "turnover_rate",
    "demand_trend_pct",
    "margin_pct",
]
CATEGORICAL_FEATURES = ["category_label"]


def _feature_descriptors(pipeline: Pipeline) -> list[dict[str, Any]]:
    preprocessor = pipeline.named_steps["preprocess"]
    numeric_pipeline = preprocessor.named_transformers_["num"]
    categorical_pipeline = preprocessor.named_transformers_["cat"]
    encoder = categorical_pipeline.named_steps["onehot"]

    numeric_names = list(numeric_pipeline.get_feature_names_out(NUMERIC_FEATURES))
    categorical_names = list(encoder.get_feature_names_out(CATEGORICAL_FEATURES))
    categories = [str(value) for value in encoder.categories_[0]]

    descriptors: list[dict[str, Any]] = []
    for source, transformed in zip(NUMERIC_FEATURES, numeric_names):
        descriptors.append({
            "kind": "numeric",
            "source": source,
            "transformed": transformed,
            "category": None,
        })

    for category, transformed in zip(categories, categorical_names):
        descriptors.append({
            "kind": "categorical",
            "source": CATEGORICAL_FEATURES[0],
            "transformed": transformed,
            "category": category,
        })

    if len(descriptors) != len(encoder.categories_[0]) + len(NUMERIC_FEATURES):
        raise RuntimeError("Feature descriptor count does not match transformed feature count.")

    return descriptors


def _condition(descriptor: dict[str, Any], threshold: float, go_left: bool) -> dict[str, Any]:
    if descriptor["kind"] == "numeric":
        return {
            "feature": descriptor["source"],
            "operator": "<=" if go_left else ">",
            "threshold": float(threshold),
            "category_value": None,
        }

    return {
        "feature": descriptor["source"],
        "operator": "!=" if go_left else "==",
        "threshold": float(threshold),
        "category_value": descriptor["category"],
    }


def _rule_text(conditions: list[dict[str, Any]]) -> str:
    parts = []
    for condition in conditions:
        value = condition["category_value"]
        rendered = value if value is not None else f"{condition['threshold']:g}"
        parts.append(f"{condition['feature']} {condition['operator']} {rendered}")

    return " AND ".join(parts)


def extract_tree(pipeline: Pipeline) -> tuple[list[dict[str, Any]], list[dict[str, Any]]]:
    classifier = pipeline.named_steps["tree"]
    tree = classifier.tree_
    classes = [str(value) for value in classifier.classes_]
    descriptors = _feature_descriptors(pipeline)

    nodes: list[dict[str, Any]] = []
    rules: list[dict[str, Any]] = []

    def walk(index: int, parent_key: int | None, depth: int, conditions: list[dict[str, Any]]) -> None:
        left = int(tree.children_left[index])
        right = int(tree.children_right[index])
        values = tree.value[index][0]
        total = float(values.sum())
        distribution = {
            label: int(round(values[position])) for position, label in enumerate(classes)
        }
        is_leaf = left == -1

        node: dict[str, Any] = {
            "node_key": index,
            "parent_node_key": parent_key,
            "depth": depth,
            "is_leaf": is_leaf,
            "split_feature": None,
            "operator": None,
            "threshold_value": None,
            "category_value": None,
            "predicted_label": None,
            "samples": int(tree.n_node_samples[index]),
            "gini": float(tree.impurity[index]),
            "class_distribution": distribution,
        }

        if not is_leaf:
            descriptor = descriptors[int(tree.feature[index])]
            threshold = float(tree.threshold[index])
            node["split_feature"] = descriptor["source"]
            node["threshold_value"] = threshold
            if descriptor["kind"] == "categorical":
                node["operator"] = "=="
                node["category_value"] = descriptor["category"]
            else:
                node["operator"] = "<="

        nodes.append(node)

        if is_leaf:
            winner = int(np.argmax(values))
            label = classes[winner]
            confidence = float(values[winner] / total) if total > 0 else 0.0
            node["predicted_label"] = label
            rules.append({
                "leaf_node_key": index,
                "leaf_key": index,
                "rule_order": len(rules) + 1,
                "conditions": [dict(condition) for condition in conditions],
                "predicted_label": label,
                "confidence": confidence,
                "support_count": int(total),
                "rule_text": _rule_text(conditions),
                "is_active": True,
            })
            return

        descriptor = descriptors[int(tree.feature[index])]
        threshold = float(tree.threshold[index])
        walk(left, index, depth + 1, conditions + [_condition(descriptor, threshold, True)])
        walk(right, index, depth + 1, conditions + [_condition(descriptor, threshold, False)])

    walk(0, None, 0, [])
    return nodes, rules


def find_leaf_keys(pipeline: Pipeline, features: Any) -> list[int]:
    transformed = pipeline.named_steps["preprocess"].transform(features)
    if hasattr(transformed, "toarray"):
        transformed = transformed.toarray()

    tree = pipeline.named_steps["tree"].tree_
    leaf_keys: list[int] = []

    for row in transformed:
        index = 0
        while tree.children_left[index] != -1:
            go_left = row[int(tree.feature[index])] <= float(tree.threshold[index])
            index = int(tree.children_left[index]) if go_left else int(tree.children_right[index])
        leaf_keys.append(index)

    return leaf_keys
