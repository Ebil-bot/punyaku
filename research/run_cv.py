"""Stratified 5-fold and 10-fold cross-validation runner for NutriCare C4.5."""

from __future__ import annotations

import json
import sys
from pathlib import Path

ROOT_DIR = Path(__file__).resolve().parent.parent
ML_SERVICE_DIR = ROOT_DIR / "ml-service"
if str(ML_SERVICE_DIR) not in sys.path:
    sys.path.insert(0, str(ML_SERVICE_DIR))

from c45.evaluation import evaluate_cross_validation  # noqa: E402
from c45.tree import export_rules, train_c45_model  # noqa: E402

DATASET_PATH = ROOT_DIR / "data" / "register_gizi_anonim.csv"
DEFAULT_OUTPUT = ROOT_DIR / "data" / "cv_summary.json"
WEB_EVAL_OUTPUT = ROOT_DIR / "storage" / "app" / "evaluasi" / "cv_summary.json"


def run_all_cv(seed: int = 42) -> dict[str, object]:
    model = train_c45_model(DATASET_PATH, seed=seed, version="c45-v1.0")
    model.save_json(ML_SERVICE_DIR / "models" / "c45_model.json")

    cv5 = evaluate_cross_validation(DATASET_PATH, folds=5, seed=seed, model_version=model.version)
    cv10 = evaluate_cross_validation(DATASET_PATH, folds=10, seed=seed, model_version=model.version)

    summary: dict[str, object] = {
        "model_version": model.version,
        "trained_at": model.trained_at,
        "seed": seed,
        "dataset_summary": model.dataset_summary,
        "baseline_note": "Hasil latih awal cross-validation 5-fold dan 10-fold adalah 98,3% (hasil latih awal, bukan akurasi final sistem).",
        "exported_rules": export_rules(model),
        "cv_5_fold": cv5,
        "cv_10_fold": cv10,
    }

    for target in (DEFAULT_OUTPUT, WEB_EVAL_OUTPUT):
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_text(json.dumps(summary, indent=2, ensure_ascii=False), encoding="utf-8")

    return summary


if __name__ == "__main__":
    result = run_all_cv()
    cv5 = result["cv_5_fold"]
    cv10 = result["cv_10_fold"]
    assert isinstance(cv5, dict) and isinstance(cv10, dict)
    print(f"5-fold CV accuracy : {cv5['accuracy_percent']}% ({cv5['correct_predictions']}/{cv5['total_samples']})")
    print(f"10-fold CV accuracy: {cv10['accuracy_percent']}% ({cv10['correct_predictions']}/{cv10['total_samples']})")
