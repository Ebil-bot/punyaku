"""Compare custom C4.5 against scikit-learn entropy tree & LLD reference rules."""

from __future__ import annotations

import sys
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.model_selection import StratifiedKFold
from sklearn.preprocessing import OneHotEncoder
from sklearn.tree import DecisionTreeClassifier

ROOT_DIR = Path(__file__).resolve().parent.parent
ML_SERVICE_DIR = ROOT_DIR / "ml-service"
if str(ML_SERVICE_DIR) not in sys.path:
    sys.path.insert(0, str(ML_SERVICE_DIR))

from c45.evaluation import evaluate_cross_validation  # noqa: E402
from c45.tree import export_rules, predict_diet_class, train_c45_model  # noqa: E402
from preprocessing.normalizer import (  # noqa: E402
    classify_diet_c45,
    normalisasi_kelompok_umur,
    ringkas_fitur_diagnosa,
)

DATASET_PATH = ROOT_DIR / "data" / "register_gizi_anonim.csv"


def run_comparison(seed: int = 42) -> None:
    df = pd.read_csv(DATASET_PATH, encoding="utf-8")
    sub = df[(df["usia"] >= 18) & (df["usia"] <= 60)].reset_index(drop=True)

    feat_df = pd.DataFrame(
        {
            "diagnosa_fitur": sub["diagnosa_medis"].apply(lambda x: ringkas_fitur_diagnosa(str(x))),
            "kelompok_umur": sub["kelompok_umur"].apply(lambda x: normalisasi_kelompok_umur(str(x))),
            "jenis_kelamin": sub["jenis_kelamin"].astype(str).str.strip().str.upper(),
        }
    )
    y = sub["kelas_diet"].astype(str).str.strip().to_numpy()

    encoder = OneHotEncoder(handle_unknown="ignore", sparse_output=False)
    x_encoded = encoder.fit_transform(feat_df)

    for folds in (5, 10):
        c45_res = evaluate_cross_validation(DATASET_PATH, folds=folds, seed=seed)
        skf = StratifiedKFold(n_splits=folds, shuffle=True, random_state=seed)
        sk_correct = 0
        for train_idx, test_idx in skf.split(np.arange(len(sub)), y):
            clf = DecisionTreeClassifier(criterion="entropy", random_state=seed)
            clf.fit(x_encoded[train_idx], y[train_idx])
            preds = clf.predict(x_encoded[test_idx])
            sk_correct += int((preds == y[test_idx]).sum())
        sk_acc = round((sk_correct / len(sub)) * 100, 2)
        print(
            f"[{folds}-fold CV] Custom C4.5: {c45_res['accuracy_percent']}% | "
            f"sklearn entropy: {sk_acc}% (initial training baseline: 98.3%)"
        )

    model = train_c45_model(DATASET_PATH, seed=seed)
    agreement = 0
    for _, row in sub.iterrows():
        c45_pred, _ = predict_diet_class(
            model,
            {
                "kelompok_umur": str(row["kelompok_umur"]),
                "jenis_kelamin": str(row["jenis_kelamin"]),
                "diagnosa_medis": str(row["diagnosa_medis"]),
            },
        )
        lld_pred = classify_diet_c45(
            str(row["diagnosa_medis"]),
            str(row["kelompok_umur"]),
            str(row["jenis_kelamin"]),
        )
        if c45_pred == lld_pred:
            agreement += 1

    print(f"C4.5 vs LLD reference rule agreement: {agreement}/{len(sub)} ({agreement / len(sub) * 100:.2f}%)")
    print("Exported C4.5 rules:")
    for rule in export_rules(model):
        print(f"  - {rule}")


if __name__ == "__main__":
    run_comparison()
