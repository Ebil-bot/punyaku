"""Unit tests for pure C4.5 decision tree (textbook formulas + dataset)."""

from __future__ import annotations

import math
from pathlib import Path

from c45.tree import (
    PohonC45,
    entropy,
    export_rules,
    gain_ratio,
    information_gain,
    predict_diet_class,
    split_info,
    train_c45_model,
)
from preprocessing.normalizer import VALID_DIET_CLASSES


def test_textbook_entropy_gain_splitinfo_gain_ratio() -> None:
    # Classic Quinlan PlayTennis subset (9 Yes, 5 No -> Entropy = 0.9403 bits)
    labels = ["Yes"] * 9 + ["No"] * 5
    ent = entropy(labels)
    expected_ent = -(9 / 14) * math.log2(9 / 14) - (5 / 14) * math.log2(5 / 14)
    assert math.isclose(ent, expected_ent, rel_tol=1e-6)
    assert math.isclose(ent, 0.94028595867, rel_tol=1e-6)

    # Outlook attribute: 5 Sunny (2Y, 3N), 4 Overcast (4Y, 0N), 5 Rain (3Y, 2N)
    outlook = (
        ["Sunny"] * 5
        + ["Overcast"] * 4
        + ["Rain"] * 5
    )
    outlook_labels = (
        ["Yes", "Yes", "No", "No", "No"]
        + ["Yes", "Yes", "Yes", "Yes"]
        + ["Yes", "Yes", "Yes", "No", "No"]
    )
    ig = information_gain(outlook_labels, outlook)
    assert math.isclose(ig, 0.24674981977, rel_tol=1e-5)

    si = split_info(outlook)
    expected_si = (
        -(5 / 14) * math.log2(5 / 14)
        - (4 / 14) * math.log2(4 / 14)
        - (5 / 14) * math.log2(5 / 14)
    )
    assert math.isclose(si, expected_si, rel_tol=1e-6)

    gr = gain_ratio(outlook_labels, outlook)
    assert math.isclose(gr, ig / si, rel_tol=1e-6)


def test_train_predict_export_and_serialization(tmp_path: Path) -> None:
    dataset = Path(__file__).resolve().parents[3] / "data" / "register_gizi_anonim.csv"
    model = train_c45_model(dataset, seed=42, version="test-v1")

    assert model.dataset_summary["total_rows"] == 405
    assert model.dataset_summary["train_rows"] == 182

    save_path = tmp_path / "c45.json"
    model.save_json(save_path)
    reloaded = PohonC45.load_json(save_path)

    for diag, expected in [
        ("DM + HT", "DM + R. Garam"),
        ("Gastritis + HT", "Lambung + R. Garam"),
        ("DM + Gastritis", "DM + Lambung"),
        ("Gastritis", "Lambung"),
        ("GEA", "R. Serat"),
        ("DM", "DM"),
        ("Hipertensi", "R. Garam"),
        ("Penyakit Tidak Dikenal XYZ", "TKTP"),
    ]:
        pred, rule_path = predict_diet_class(
            reloaded,
            {"kelompok_umur": "35–55", "jenis_kelamin": "P", "diagnosa_medis": diag},
        )
        assert pred == expected
        assert pred in VALID_DIET_CLASSES
        assert len(rule_path) >= 1

    rules = export_rules(reloaded)
    assert len(rules) >= 8
