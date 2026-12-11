"""Preprocessing helpers for NutriCare C4.5 classifier (pure Python, no web/DB deps)."""

from __future__ import annotations

import re

VALID_DIET_CLASSES: tuple[str, ...] = (
    "TKTP",
    "Lambung",
    "R. Garam",
    "R. Serat",
    "DM",
    "DM + R. Garam",
    "DM + Lambung",
    "Lambung + R. Garam",
)

VALID_AGE_GROUPS: tuple[str, ...] = ("<35", "35–55", ">55")
VALID_SEXES: tuple[str, ...] = ("L", "P")

_SYNONYM_RULES: tuple[tuple[re.Pattern[str], str], ...] = (
    (re.compile(r"\b(diabetes\s*melitus|diabetes|dm(\s*tipe\s*[12])?)\b", re.I), "DM"),
    (re.compile(r"\b(hipertensi|ht)\b", re.I), "HT"),
    (re.compile(r"\bgastritis\b", re.I), "Gastritis"),
    (re.compile(r"\bgerd\b", re.I), "GERD"),
    (re.compile(r"\b(gastroenteritis|gea)\b", re.I), "GEA"),
    (re.compile(r"\b(cva|stroke)\b", re.I), "CVA"),
    (re.compile(r"\btumor\b", re.I), "Tumor"),
)

_PRIORITY_ORDER: tuple[str, ...] = ("DM", "Gastritis", "GERD", "GEA", "HT", "CVA", "Tumor")


def kelompok_umur(usia: int) -> str:
    """Map numeric age in years to NutriCare age group (<35, 35–55, >55)."""
    if usia < 0:
        raise ValueError("Usia tidak boleh negatif.")
    if usia < 35:
        return "<35"
    if usia <= 55:
        return "35–55"
    return ">55"


def normalisasi_kelompok_umur(nilai: str) -> str:
    """Normalize hyphen variants ('35-55' or '35–55') into canonical KelompokUmur."""
    cleaned = nilai.strip().replace("-", "–")
    if cleaned not in VALID_AGE_GROUPS:
        raise ValueError(f"Kelompok umur tidak sah: {nilai!r}")
    return cleaned


def normalisasi_diagnosa(teks: str) -> list[str]:
    """Convert raw medical diagnosis text into canonical diagnosis tokens."""
    text = teks.strip()
    if not text:
        return []

    tokens: list[str] = []
    for pattern, canonical in _SYNONYM_RULES:
        if pattern.search(text) and canonical not in tokens:
            tokens.append(canonical)

    if tokens:
        order_idx = {name: i for i, name in enumerate(_PRIORITY_ORDER)}
        tokens.sort(key=lambda t: order_idx.get(t, 99))
        return tokens

    parts = [p.strip() for p in re.split(r"[+,/;]", text) if p.strip()]
    return parts if parts else [text]


def ringkas_fitur_diagnosa(teks: str) -> str:
    """Build canonical diagnosis feature string for C4.5 multi-way categorical splitting."""
    tokens = normalisasi_diagnosa(teks)
    clinical = [t for t in tokens if t in _PRIORITY_ORDER]
    if not clinical:
        return "Lainnya"

    clinical_set = set(clinical)
    if "DM" in clinical_set and "HT" in clinical_set:
        return "DM + HT"
    if "DM" in clinical_set and "Gastritis" in clinical_set:
        return "DM + Gastritis"
    if "Gastritis" in clinical_set and "HT" in clinical_set:
        return "Gastritis + HT"
    if "Gastritis" in clinical_set or "GERD" in clinical_set:
        return "Gastritis" if "Gastritis" in clinical_set else "GERD"
    if "GEA" in clinical_set:
        return "GEA"
    if "DM" in clinical_set:
        return "DM"
    for tok in ("HT", "CVA", "Tumor"):
        if tok in clinical_set:
            return tok
    return clinical[0]


def classify_diet_c45(diagnosa: str, kelompok_umur: str, jenis_kelamin: str) -> str:
    """Reference rule-based IF-ELSE representation from LLD 1.3."""
    _ = (kelompok_umur, jenis_kelamin)
    diag = diagnosa.strip().lower()
    if ("dm" in diag or "diabetes" in diag) and ("ht" in diag or "hipertensi" in diag):
        return "DM + R. Garam"
    if ("dm" in diag or "diabetes" in diag) and "gastritis" in diag:
        return "DM + Lambung"
    if "gastritis" in diag and ("ht" in diag or "hipertensi" in diag):
        return "Lambung + R. Garam"
    if "gastritis" in diag or "gerd" in diag:
        return "Lambung"
    if "gea" in diag or "gastroenteritis" in diag:
        return "R. Serat"
    if "dm" in diag or "diabetes" in diag:
        return "DM"
    if "ht" in diag or "hipertensi" in diag or "cva" in diag or "tumor" in diag:
        return "R. Garam"
    return "TKTP"
