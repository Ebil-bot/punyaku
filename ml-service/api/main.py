"""Internal FastAPI service for NutriCare C4.5 classification."""

from __future__ import annotations

import os
from contextlib import asynccontextmanager
from pathlib import Path
from typing import Any

from fastapi import Depends, FastAPI, Header, HTTPException, status
from pydantic import BaseModel, Field

from c45.evaluation import evaluate_cross_validation
from c45.tree import PohonC45, export_rules, predict_diet_class, train_c45_model

ML_DIR = Path(__file__).resolve().parent.parent
ROOT_DIR = ML_DIR.parent
DEFAULT_DATASET_PATH = Path(
    os.getenv("ML_DATASET_PATH", str(ROOT_DIR / "data" / "register_gizi_anonim.csv"))
)
DEFAULT_MODEL_PATH = Path(
    os.getenv("ML_MODEL_PATH", str(ML_DIR / "models" / "c45_model.json"))
)


def _get_expected_token() -> str:
    return os.getenv("ML_SERVICE_TOKEN", "nutricare-internal-dev-token")


def verify_internal_token(x_internal_token: str | None = Header(default=None)) -> None:
    expected = _get_expected_token()
    if not x_internal_token or x_internal_token != expected:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Token internal layanan ML tidak valid atau tidak ada.",
        )


class ModelState:
    model: PohonC45 | None = None


state = ModelState()


def load_or_train_default_model() -> PohonC45:
    if DEFAULT_MODEL_PATH.exists():
        state.model = PohonC45.load_json(DEFAULT_MODEL_PATH)
        return state.model
    if DEFAULT_DATASET_PATH.exists():
        model = train_c45_model(DEFAULT_DATASET_PATH, seed=42, version="c45-initial-v1")
        model.save_json(DEFAULT_MODEL_PATH)
        state.model = model
        return model
    raise RuntimeError("Dataset dan berkas model C4.5 tidak ditemukan.")


def get_active_model() -> PohonC45:
    if state.model is None:
        return load_or_train_default_model()
    return state.model


@asynccontextmanager
async def lifespan(_app: FastAPI) -> Any:
    if DEFAULT_MODEL_PATH.exists() or DEFAULT_DATASET_PATH.exists():
        load_or_train_default_model()
    yield


app = FastAPI(
    title="NutriCare Internal C4.5 ML Service",
    version="1.0.0",
    lifespan=lifespan,
)


class PredictRequest(BaseModel):
    kelompok_umur: str = Field(..., examples=["35–55"])
    jenis_kelamin: str = Field(..., pattern="^[LP]$")
    diagnosa_medis: str = Field(..., min_length=1)


class PredictResponse(BaseModel):
    predicted_diet_class: str
    rule_path: list[str]
    model_version: str


class TrainRequest(BaseModel):
    dataset: str | None = None
    seed: int = 42


class EvaluateRequest(BaseModel):
    folds: int = Field(default=5, ge=5, le=10)
    seed: int = 42


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok"}


@app.get("/model", dependencies=[Depends(verify_internal_token)])
def get_model_info() -> dict[str, Any]:
    model = get_active_model()
    return {
        "version": model.version,
        "trained_at": model.trained_at,
        "seed": model.seed,
        "dataset_summary": model.dataset_summary,
        "rules_count": len(export_rules(model)),
    }


@app.post("/predict", response_model=PredictResponse, dependencies=[Depends(verify_internal_token)])
def predict(payload: PredictRequest) -> PredictResponse:
    model = get_active_model()
    try:
        diet_class, rule_path = predict_diet_class(model, payload.model_dump())
    except ValueError as exc:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_CONTENT,
            detail=str(exc),
        ) from exc
    return PredictResponse(
        predicted_diet_class=diet_class,
        rule_path=rule_path,
        model_version=model.version,
    )


@app.post("/train", dependencies=[Depends(verify_internal_token)])
def train(payload: TrainRequest) -> dict[str, Any]:
    dataset_path = DEFAULT_DATASET_PATH
    if payload.dataset:
        candidate = (ROOT_DIR / "data" / Path(payload.dataset).name).resolve()
        if not candidate.exists():
            raise HTTPException(
                status_code=status.HTTP_404_NOT_FOUND,
                detail=f"Dataset anonim tidak ditemukan: {payload.dataset}",
            )
        dataset_path = candidate

    model = train_c45_model(dataset_path, seed=payload.seed)
    model.save_json(DEFAULT_MODEL_PATH)
    state.model = model
    return {
        "version": model.version,
        "trained_at": model.trained_at,
        "seed": model.seed,
        "dataset_summary": model.dataset_summary,
    }


@app.post("/evaluate", dependencies=[Depends(verify_internal_token)])
def evaluate(payload: EvaluateRequest) -> dict[str, Any]:
    if payload.folds not in (5, 10):
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_CONTENT,
            detail="Jumlah fold harus 5 atau 10.",
        )
    model = get_active_model()
    return evaluate_cross_validation(
        DEFAULT_DATASET_PATH,
        folds=payload.folds,
        seed=payload.seed,
        model_version=model.version,
    )
