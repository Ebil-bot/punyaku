"""API tests for internal FastAPI ML service."""

from __future__ import annotations

import time

from fastapi.testclient import TestClient

from api.main import app

HEADERS = {"X-Internal-Token": "nutricare-internal-dev-token"}


def test_health_and_token_guard() -> None:
    with TestClient(app) as client:
        assert client.get("/health").status_code == 200
        assert client.get("/model").status_code == 401
        assert client.post(
            "/predict",
            json={"kelompok_umur": "35–55", "jenis_kelamin": "P", "diagnosa_medis": "DM + HT"},
        ).status_code == 401
        assert client.post(
            "/predict",
            headers={"X-Internal-Token": "wrong"},
            json={"kelompok_umur": "35–55", "jenis_kelamin": "P", "diagnosa_medis": "DM + HT"},
        ).status_code == 401


def test_model_predict_train_and_evaluate() -> None:
    with TestClient(app) as client:
        model_resp = client.get("/model", headers=HEADERS)
        assert model_resp.status_code == 200
        assert model_resp.json()["dataset_summary"]["train_rows"] == 182

        start = time.perf_counter()
        pred_resp = client.post(
            "/predict",
            headers=HEADERS,
            json={"kelompok_umur": "35–55", "jenis_kelamin": "P", "diagnosa_medis": "DM + HT"},
        )
        elapsed_ms = (time.perf_counter() - start) * 1000
        assert pred_resp.status_code == 200
        body = pred_resp.json()
        assert body["predicted_diet_class"] == "DM + R. Garam"
        assert len(body["rule_path"]) >= 1
        assert elapsed_ms < 500

        eval_resp = client.post("/evaluate", headers=HEADERS, json={"folds": 5, "seed": 42})
        assert eval_resp.status_code == 200
        eval_body = eval_resp.json()
        assert eval_body["folds"] == 5
        assert eval_body["accuracy_percent"] >= 95.0

        train_resp = client.post("/train", headers=HEADERS, json={"seed": 42})
        assert train_resp.status_code == 200
        assert train_resp.json()["dataset_summary"]["train_rows"] == 182
