"""Pure C4.5 Decision Tree implementation for NutriCare (no web or DB dependencies)."""

from __future__ import annotations

import json
import math
from collections import Counter
from collections.abc import Sequence
from dataclasses import dataclass, field
from datetime import UTC, datetime
from pathlib import Path
from typing import Any

import pandas as pd

from preprocessing.normalizer import (
    VALID_DIET_CLASSES,
    normalisasi_kelompok_umur,
    ringkas_fitur_diagnosa,
)

FEATURE_COLUMNS: tuple[str, ...] = ("diagnosa_fitur", "kelompok_umur", "jenis_kelamin")
FEATURE_LABELS: dict[str, str] = {
    "diagnosa_fitur": "Diagnosa",
    "kelompok_umur": "Kelompok Umur",
    "jenis_kelamin": "Jenis Kelamin",
}


def entropy(labels: Sequence[str]) -> float:
    """Compute Shannon entropy in bits: sum(-p_i * log2(p_i))."""
    total = len(labels)
    if total == 0:
        return 0.0
    counts = Counter(labels)
    result = 0.0
    for count in counts.values():
        if count > 0:
            prob = count / total
            result -= prob * math.log2(prob)
    return result


def information_gain(labels: Sequence[str], feature_values: Sequence[str]) -> float:
    """Compute Information Gain Gain(S, A) for categorical attribute A."""
    total = len(labels)
    if total == 0 or len(feature_values) != total:
        return 0.0
    base_entropy = entropy(labels)
    subsets: dict[str, list[str]] = {}
    for val, lbl in zip(feature_values, labels, strict=True):
        subsets.setdefault(val, []).append(lbl)

    weighted_entropy = sum(
        (len(sub) / total) * entropy(sub) for sub in subsets.values()
    )
    return max(0.0, base_entropy - weighted_entropy)


def split_info(feature_values: Sequence[str]) -> float:
    """Compute SplitInformation(S, A) = -sum((|S_v|/|S|) * log2(|S_v|/|S|))."""
    total = len(feature_values)
    if total == 0:
        return 0.0
    counts = Counter(feature_values)
    result = 0.0
    for count in counts.values():
        if count > 0:
            prob = count / total
            result -= prob * math.log2(prob)
    return result


def gain_ratio(labels: Sequence[str], feature_values: Sequence[str]) -> float:
    """Compute C4.5 Gain Ratio = Gain(S, A) / SplitInfo(S, A)."""
    split = split_info(feature_values)
    if split <= 1e-12:
        return 0.0
    return information_gain(labels, feature_values) / split


@dataclass
class TreeNode:
    """Node in the C4.5 multi-way categorical decision tree."""

    majority_label: str
    samples: int
    distribution: dict[str, int]
    is_leaf: bool = True
    attribute: str | None = None
    gain_ratio_value: float = 0.0
    children: dict[str, TreeNode] = field(default_factory=dict)

    def to_dict(self) -> dict[str, Any]:
        payload: dict[str, Any] = {
            "is_leaf": self.is_leaf,
            "majority_label": self.majority_label,
            "samples": self.samples,
            "distribution": self.distribution,
        }
        if not self.is_leaf and self.attribute is not None:
            payload["attribute"] = self.attribute
            payload["gain_ratio"] = round(self.gain_ratio_value, 6)
            payload["children"] = {k: v.to_dict() for k, v in self.children.items()}
        return payload

    @classmethod
    def from_dict(cls, data: dict[str, Any]) -> TreeNode:
        children_raw = data.get("children", {})
        children = {k: cls.from_dict(v) for k, v in children_raw.items()}
        return cls(
            majority_label=str(data["majority_label"]),
            samples=int(data["samples"]),
            distribution={str(k): int(v) for k, v in data["distribution"].items()},
            is_leaf=bool(data["is_leaf"]),
            attribute=str(data["attribute"]) if data.get("attribute") is not None else None,
            gain_ratio_value=float(data.get("gain_ratio", 0.0)),
            children=children,
        )


@dataclass
class PohonC45:
    """Trained C4.5 Decision Tree model with metadata for reproducibility."""

    root: TreeNode
    version: str
    trained_at: str
    seed: int
    dataset_summary: dict[str, Any]

    def to_dict(self) -> dict[str, Any]:
        return {
            "version": self.version,
            "trained_at": self.trained_at,
            "seed": self.seed,
            "dataset_summary": self.dataset_summary,
            "root": self.root.to_dict(),
        }

    @classmethod
    def from_dict(cls, data: dict[str, Any]) -> PohonC45:
        return cls(
            root=TreeNode.from_dict(data["root"]),
            version=str(data["version"]),
            trained_at=str(data["trained_at"]),
            seed=int(data["seed"]),
            dataset_summary=dict(data["dataset_summary"]),
        )

    def save_json(self, path: str | Path) -> Path:
        target = Path(path)
        target.parent.mkdir(parents=True, exist_ok=True)
        payload = json.dumps(self.to_dict(), indent=2, ensure_ascii=False)
        target.write_text(payload, encoding="utf-8")
        return target

    @classmethod
    def load_json(cls, path: str | Path) -> PohonC45:
        data = json.loads(Path(path).read_text(encoding="utf-8"))
        return cls.from_dict(data)


def _majority_class(labels: Sequence[str]) -> str:
    counts = Counter(labels)
    if not counts:
        return "TKTP"
    # Deterministic tie-breaking using VALID_DIET_CLASSES priority
    order = {name: i for i, name in enumerate(VALID_DIET_CLASSES)}
    return max(counts.keys(), key=lambda lbl: (counts[lbl], -order.get(lbl, 999)))


def _build_tree(
    rows: list[dict[str, str]],
    labels: list[str],
    available_attrs: tuple[str, ...],
    min_samples_split: int = 2,
    prune: bool = True,
) -> TreeNode:
    dist = dict(sorted(Counter(labels).items()))
    maj = _majority_class(labels)
    total = len(labels)

    if len(set(labels)) <= 1 or total < min_samples_split or not available_attrs:
        return TreeNode(majority_label=maj, samples=total, distribution=dist, is_leaf=True)

    best_attr: str | None = None
    best_gr = 0.0
    for attr in available_attrs:
        vals = [r[attr] for r in rows]
        gr = gain_ratio(labels, vals)
        if gr > best_gr:
            best_gr = gr
            best_attr = attr

    if best_attr is None or best_gr <= 1e-12:
        return TreeNode(majority_label=maj, samples=total, distribution=dist, is_leaf=True)

    remaining_attrs = tuple(a for a in available_attrs if a != best_attr)
    grouped_rows: dict[str, list[dict[str, str]]] = {}
    grouped_labels: dict[str, list[str]] = {}
    for row, lbl in zip(rows, labels, strict=True):
        val = row[best_attr]
        grouped_rows.setdefault(val, []).append(row)
        grouped_labels.setdefault(val, []).append(lbl)

    children: dict[str, TreeNode] = {}
    for val in sorted(grouped_rows.keys()):
        children[val] = _build_tree(
            grouped_rows[val],
            grouped_labels[val],
            remaining_attrs,
            min_samples_split=min_samples_split,
            prune=prune,
        )

    # Bottom-up pruning: collapse redundant subtrees where all children are leaves with same class
    if prune and children and all(c.is_leaf for c in children.values()):
        child_labels = {c.majority_label for c in children.values()}
        if len(child_labels) == 1:
            return TreeNode(
                majority_label=next(iter(child_labels)),
                samples=total,
                distribution=dist,
                is_leaf=True,
            )

    return TreeNode(
        majority_label=maj,
        samples=total,
        distribution=dist,
        is_leaf=False,
        attribute=best_attr,
        gain_ratio_value=best_gr,
        children=children,
    )


def prepare_records_from_dataframe(
    df: pd.DataFrame,
    min_age: int | None = 18,
    max_age: int | None = 60,
) -> tuple[list[dict[str, str]], list[str], int]:
    """Filter dataset by age (18-60 for training sample) and build feature dicts."""
    total_rows = len(df)
    filtered = df
    if "usia" in df.columns and min_age is not None and max_age is not None:
        filtered = df[(df["usia"] >= min_age) & (df["usia"] <= max_age)]

    rows: list[dict[str, str]] = []
    labels: list[str] = []
    for _, item in filtered.iterrows():
        label = str(item["kelas_diet"]).strip()
        if label not in VALID_DIET_CLASSES:
            raise ValueError(f"Label diet di luar KelasDiet sah: {label!r}")
        rows.append(
            {
                "diagnosa_fitur": ringkas_fitur_diagnosa(str(item["diagnosa_medis"])),
                "kelompok_umur": normalisasi_kelompok_umur(str(item["kelompok_umur"])),
                "jenis_kelamin": str(item["jenis_kelamin"]).strip().upper(),
            }
        )
        labels.append(label)

    return rows, labels, total_rows


def train_from_rows(
    rows: list[dict[str, str]],
    labels: list[str],
    features: tuple[str, ...] = FEATURE_COLUMNS,
    seed: int = 42,
    version: str = "c45-v1.0",
    total_rows: int | None = None,
    prune: bool = True,
) -> PohonC45:
    """Train a C4.5 tree directly from pre-built categorical feature rows."""
    root = _build_tree(rows, labels, features, min_samples_split=2, prune=prune)
    dist = dict(sorted(Counter(labels).items()))
    return PohonC45(
        root=root,
        version=version,
        trained_at=datetime.now(UTC).isoformat().replace("+00:00", "Z"),
        seed=seed,
        dataset_summary={
            "total_rows": total_rows if total_rows is not None else len(rows),
            "train_rows": len(rows),
            "age_filter": "18-60",
            "features": list(features),
            "class_distribution": dist,
        },
    )


def train_c45_model(
    dataset_path: str | Path,
    seed: int = 42,
    version: str | None = None,
    prune: bool = True,
) -> PohonC45:
    """Train NutriCare C4.5 decision tree on the anonymized nutrition register CSV."""
    path = Path(dataset_path)
    df = pd.read_csv(path, encoding="utf-8")
    rows, labels, total_rows = prepare_records_from_dataframe(df, min_age=18, max_age=60)
    resolved_version = version or f"c45-{datetime.now(UTC).strftime('%Y%m%d%H%M%S')}"
    return train_from_rows(
        rows=rows,
        labels=labels,
        features=FEATURE_COLUMNS,
        seed=seed,
        version=resolved_version,
        total_rows=total_rows,
        prune=prune,
    )


def predict_diet_class(model: PohonC45, features: dict[str, str]) -> tuple[str, list[str]]:
    """Predict diet class and return (predicted_diet_class, rule_path)."""
    ku = normalisasi_kelompok_umur(str(features.get("kelompok_umur", "35–55")))
    jk = str(features.get("jenis_kelamin", "P")).strip().upper()
    diag_raw = str(features.get("diagnosa_medis", "")).strip()
    diag_feat = ringkas_fitur_diagnosa(diag_raw)

    vector = {
        "diagnosa_fitur": diag_feat,
        "kelompok_umur": ku,
        "jenis_kelamin": jk,
    }

    node = model.root
    rule_path: list[str] = []
    while not node.is_leaf and node.attribute is not None:
        attr = node.attribute
        val = vector.get(attr, "")
        pretty_attr = FEATURE_LABELS.get(attr, attr)
        if val in node.children:
            display_val = diag_raw if (attr == "diagnosa_fitur" and diag_raw) else val
            rule_path.append(f"{pretty_attr}: {display_val}")
            node = node.children[val]
        else:
            rule_path.append(f"{pretty_attr}: {val} (fallback mayoritas)")
            break

    predicted = node.majority_label
    if predicted not in VALID_DIET_CLASSES:
        predicted = "TKTP"
    if not rule_path:
        rule_path.append(f"Diagnosa: {diag_raw or diag_feat}")
    return predicted, rule_path


def export_rules(model: PohonC45) -> list[str]:
    """Export human-readable IF-THEN rules from the trained C4.5 decision tree."""
    rules: list[str] = []

    def _walk(node: TreeNode, conditions: list[str]) -> None:
        if node.is_leaf or node.attribute is None:
            cond_str = " AND ".join(conditions) if conditions else "TRUE"
            rules.append(
                f"IF {cond_str} THEN KelasDiet = {node.majority_label} (n={node.samples})"
            )
            return
        pretty_attr = FEATURE_LABELS.get(node.attribute, node.attribute)
        for val, child in node.children.items():
            _walk(child, [*conditions, f"{pretty_attr} == '{val}'"])

    _walk(model.root, [])
    return rules
