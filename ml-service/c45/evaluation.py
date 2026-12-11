"""Stratified k-fold cross-validation & confusion matrix evaluator for C4.5."""

from __future__ import annotations

from pathlib import Path
from typing import Any

import numpy as np
import pandas as pd
from sklearn.model_selection import StratifiedKFold

from c45.tree import (
    FEATURE_COLUMNS,
    PohonC45,
    predict_diet_class,
    prepare_records_from_dataframe,
    train_from_rows,
)
from preprocessing.normalizer import VALID_DIET_CLASSES


def _safe_div(num: float, den: float) -> float:
    return round(num / den, 4) if den > 0 else 0.0


def compute_metrics(
    y_true: list[str],
    y_pred: list[str],
    labels: tuple[str, ...] = VALID_DIET_CLASSES,
) -> dict[str, Any]:
    """Compute overall accuracy, confusion matrix, and per-class precision/recall/F1."""
    present = [lbl for lbl in labels if lbl in y_true or lbl in y_pred]
    idx_map = {lbl: i for i, lbl in enumerate(present)}
    matrix = [[0 for _ in present] for _ in present]

    for t, p in zip(y_true, y_pred, strict=True):
        matrix[idx_map[t]][idx_map[p]] += 1

    total = len(y_true)
    correct = sum(1 for t, p in zip(y_true, y_pred, strict=True) if t == p)
    accuracy = round(correct / total, 4) if total > 0 else 0.0

    per_class: dict[str, dict[str, float | int]] = {}
    for i, lbl in enumerate(present):
        tp = matrix[i][i]
        fp = sum(matrix[r][i] for r in range(len(present)) if r != i)
        fn = sum(matrix[i][c] for c in range(len(present)) if c != i)
        support = sum(matrix[i])
        prec = _safe_div(tp, tp + fp)
        rec = _safe_div(tp, tp + fn)
        f1 = _safe_div(2 * prec * rec, prec + rec)
        per_class[lbl] = {
            "support": support,
            "precision": prec,
            "recall": rec,
            "f1_score": f1,
        }

    return {
        "accuracy": accuracy,
        "accuracy_percent": round(accuracy * 100, 2),
        "total_samples": total,
        "correct_predictions": correct,
        "labels": present,
        "confusion_matrix": matrix,
        "per_class": per_class,
    }


def evaluate_cross_validation(
    dataset_path: str | Path,
    folds: int = 5,
    seed: int = 42,
    model_version: str = "c45-cv",
) -> dict[str, Any]:
    """Run stratified k-fold cross-validation on age 18-60 training subset."""
    if folds not in (5, 10):
        raise ValueError("Jumlah fold harus 5 atau 10.")

    df = pd.read_csv(dataset_path, encoding="utf-8")
    filtered = df[(df["usia"] >= 18) & (df["usia"] <= 60)].reset_index(drop=True)
    rows, labels, total_rows = prepare_records_from_dataframe(df, min_age=18, max_age=60)

    skf = StratifiedKFold(n_splits=folds, shuffle=True, random_state=seed)
    y_array = np.array(labels)
    x_indices = np.arange(len(rows))

    all_true: list[str] = []
    all_pred: list[str] = []
    fold_accuracies: list[float] = []

    for fold_idx, (train_idx, test_idx) in enumerate(skf.split(x_indices, y_array), start=1):
        train_rows = [rows[int(i)] for i in train_idx]
        train_labels = [labels[int(i)] for i in train_idx]
        fold_model: PohonC45 = train_from_rows(
            rows=train_rows,
            labels=train_labels,
            features=FEATURE_COLUMNS,
            seed=seed,
            version=f"{model_version}-fold{fold_idx}",
            total_rows=len(train_rows),
        )

        fold_correct = 0
        for i in test_idx:
            raw_row = filtered.iloc[int(i)]
            pred, _ = predict_diet_class(
                fold_model,
                {
                    "kelompok_umur": str(raw_row["kelompok_umur"]),
                    "jenis_kelamin": str(raw_row["jenis_kelamin"]),
                    "diagnosa_medis": str(raw_row["diagnosa_medis"]),
                },
            )
            true_lbl = labels[int(i)]
            all_true.append(true_lbl)
            all_pred.append(pred)
            if pred == true_lbl:
                fold_correct += 1
        fold_accuracies.append(round((fold_correct / len(test_idx)) * 100, 2))

    metrics = compute_metrics(all_true, all_pred)
    return {
        "folds": folds,
        "seed": seed,
        "dataset": Path(dataset_path).name,
        "total_dataset_rows": total_rows,
        "train_subset_rows": len(rows),
        "age_filter": "18-60",
        "model_version": model_version,
        "baseline_note": (
            "Hasil latih awal cross-validation 5-fold dan 10-fold pada baseline adalah 98,3% "
            "(bukan akurasi final sistem)."
        ),
        "fold_accuracies_percent": fold_accuracies,
        **metrics,
    }
