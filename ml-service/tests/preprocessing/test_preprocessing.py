"""Unit tests for NutriCare preprocessing helpers."""

from __future__ import annotations

import pytest

from preprocessing.normalizer import (
    VALID_DIET_CLASSES,
    classify_diet_c45,
    kelompok_umur,
    normalisasi_diagnosa,
    normalisasi_kelompok_umur,
    ringkas_fitur_diagnosa,
)


def test_kelompok_umur_boundaries() -> None:
    assert kelompok_umur(18) == "<35"
    assert kelompok_umur(34) == "<35"
    assert kelompok_umur(35) == "35–55"
    assert kelompok_umur(55) == "35–55"
    assert kelompok_umur(56) == ">55"
    assert kelompok_umur(60) == ">55"

    with pytest.raises(ValueError):
        kelompok_umur(-1)


def test_normalisasi_kelompok_umur_hyphen_variants() -> None:
    assert normalisasi_kelompok_umur("35-55") == "35–55"
    assert normalisasi_kelompok_umur("35–55") == "35–55"
    assert normalisasi_kelompok_umur("<35") == "<35"
    assert normalisasi_kelompok_umur(">55") == ">55"


def test_normalisasi_diagnosa_synonyms_and_combinations() -> None:
    assert normalisasi_diagnosa("Diabetes Melitus + Hipertensi") == ["DM", "HT"]
    assert normalisasi_diagnosa("DM Tipe 2 + Gastritis") == ["DM", "Gastritis"]
    assert normalisasi_diagnosa("Gastroenteritis") == ["GEA"]
    assert normalisasi_diagnosa("Susp. Tumor Abdomen") == ["Tumor"]
    assert normalisasi_diagnosa("Obs. Febris") == ["Obs. Febris"]


def test_ringkas_fitur_diagnosa() -> None:
    assert ringkas_fitur_diagnosa("DM + HT") == "DM + HT"
    assert ringkas_fitur_diagnosa("Diabetes Melitus + Hipertensi") == "DM + HT"
    assert ringkas_fitur_diagnosa("HT + ISPA") == "HT"
    assert ringkas_fitur_diagnosa("Obs. Febris") == "Lainnya"


def test_classify_diet_c45_reference_rules() -> None:
    assert classify_diet_c45("DM + HT", "35–55", "P") == "DM + R. Garam"
    assert classify_diet_c45("DM + Gastritis", "35–55", "L") == "DM + Lambung"
    assert classify_diet_c45("Gastritis + HT", ">55", "P") == "Lambung + R. Garam"
    assert classify_diet_c45("GERD", "<35", "L") == "Lambung"
    assert classify_diet_c45("GEA", "<35", "P") == "R. Serat"
    assert classify_diet_c45("Diabetes Melitus", "35–55", "L") == "DM"
    assert classify_diet_c45("Hipertensi", ">55", "P") == "R. Garam"
    assert classify_diet_c45("CVA", ">55", "L") == "R. Garam"
    assert classify_diet_c45("Susp. Tumor Abdomen", "35–55", "P") == "R. Garam"
    assert classify_diet_c45("Obs. Febris", "<35", "L") == "TKTP"

    for diet in (
        classify_diet_c45("DM + HT", "35–55", "P"),
        classify_diet_c45("Obs. Febris", "<35", "L"),
    ):
        assert diet in VALID_DIET_CLASSES
