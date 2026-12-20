from typing import Any

from sklearn.metrics import accuracy_score, confusion_matrix, precision_recall_fscore_support


def evaluate_model(model: Any, features: Any, y_true: Any, labels: list[str] | None = None) -> dict[str, Any]:
    y_pred = model.predict(features)
    true_values = [str(value) for value in y_true]
    pred_values = [str(value) for value in y_pred]

    if labels is None:
        labels = sorted(set(true_values) | set(pred_values))

    precision, recall, f1, _ = precision_recall_fscore_support(
        true_values,
        pred_values,
        labels=labels,
        average="macro",
        zero_division=0,
    )
    matrix = confusion_matrix(true_values, pred_values, labels=labels)

    return {
        "accuracy": float(accuracy_score(true_values, pred_values)),
        "precision_macro": float(precision),
        "recall_macro": float(recall),
        "f1_macro": float(f1),
        "confusion_matrix": matrix.astype(int).tolist(),
        "confusion_matrix_labels": labels,
        "class_distribution": {
            label: int(true_values.count(label)) for label in labels
        },
    }
