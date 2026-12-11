"""Anonymize and export the Puskesmas Pragaan October 2026 nutrition register dataset.

Strips all PII (Nama Pasien, Alamat, No, Tanggal) and outputs only non-PII columns
required by C4.5 training & evaluation: usia, kelompok_umur, jenis_kelamin,
diagnosa_medis, kelas_diet.
"""

from __future__ import annotations

import re
from pathlib import Path

import pandas as pd

ROOT_DIR = Path(__file__).resolve().parent.parent
SOURCE_XLSX = ROOT_DIR / "docs" / "dataset-oktober-2026-final.xlsx"
OUTPUT_CSV = ROOT_DIR / "data" / "register_gizi_anonim.csv"

CANONICAL_DIET_MAP: dict[str, str] = {
    "R. Garam + Lambung": "Lambung + R. Garam",
}

VALID_DIET_CLASSES: frozenset[str] = frozenset(
    {
        "TKTP",
        "Lambung",
        "R. Garam",
        "R. Serat",
        "DM",
        "DM + R. Garam",
        "DM + Lambung",
        "Lambung + R. Garam",
    }
)


def parse_usia(raw_value: object) -> int:
    text = str(raw_value).strip().lower()
    if match_yr := re.match(r"^(\d+)\s*(th|tahun)?$", text):
        return int(match_yr.group(1))
    if re.match(r"^(\d+)\s*(bl|bln|bulan|hr|hari)$", text):
        return 0
    raise ValueError(f"Format umur tidak dikenali: {raw_value!r}")


def map_kelompok_umur(usia: int) -> str:
    if usia < 35:
        return "<35"
    if usia <= 55:
        return "35–55"
    return ">55"


def prepare_dataset(
    source_path: Path = SOURCE_XLSX,
    output_path: Path = OUTPUT_CSV,
) -> tuple[int, int]:
    df = pd.read_excel(source_path, sheet_name="Oktober 2026")

    rows: list[dict[str, object]] = []
    for _, row in df.iterrows():
        usia = parse_usia(row["Umur"])
        jk = str(row["Jenis Kelamin"]).strip().upper()
        if jk not in {"L", "P"}:
            raise ValueError(f"Jenis kelamin tidak sah: {jk!r}")
        diagnosa = str(row["Diagnosa Medis"]).strip()
        raw_diet = str(row["Diet"]).strip()
        kelas_diet = CANONICAL_DIET_MAP.get(raw_diet, raw_diet)
        if kelas_diet not in VALID_DIET_CLASSES:
            raise ValueError(f"Kelas diet tidak sah: {kelas_diet!r}")

        rows.append(
            {
                "usia": usia,
                "kelompok_umur": map_kelompok_umur(usia),
                "jenis_kelamin": jk,
                "diagnosa_medis": diagnosa,
                "kelas_diet": kelas_diet,
            }
        )

    out_df = pd.DataFrame(rows)
    output_path.parent.mkdir(parents=True, exist_ok=True)
    out_df.to_csv(output_path, index=False, encoding="utf-8")

    train_count = int(((out_df["usia"] >= 18) & (out_df["usia"] <= 60)).sum())
    return len(out_df), train_count


if __name__ == "__main__":
    total, train_18_60 = prepare_dataset()
    print(f"Exported {total} anonymized rows to {OUTPUT_CSV} (age 18-60 train subset: {train_18_60})")
