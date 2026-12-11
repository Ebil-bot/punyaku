# AGENTS.md - Repository Guidelines for AI Coding Agents

## Project Overview
NutriCare: Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap Puskesmas Pragaan berbasis web dengan arsitektur dua lapis (*Dual-Stage Architecture*: Klasifikasi C4.5 + Penapisan Konstrain Dapur).

## Fakta Patokan (Wajib Dipatuhi)
- **Dataset:** Register gizi Puskesmas Pragaan, Oktober 2026, 405 baris.
- **Sampel Latih:** Usia 18–60 tahun = 182 baris.
- **Fitur Model C4.5:** Kelompok umur (<35 / 35–55 / >55), jenis kelamin, diagnosa medis.
- **Hasil Latih Awal:** Cross-validation 5-fold dan 10-fold sama-sama 98,3% (hasil latih awal, bukan akurasi final sistem).
- **Label Diet Sah:** TKTP, Lambung, R. Garam, R. Serat, DM, serta kombinasinya (mis. `DM + R. Garam`, `DM + Lambung`, `Lambung + R. Garam`).
- **Skema Database (5 Tabel ERD Bab 3, MySQL 8):** `pengguna`, `pasien`, `rekam_medis_harian`, `resep_menu`, `etiket_saji`. Tidak ada tabel tambahan: siklus menu 10 hari, log audit, dan data evaluasi disimpan sebagai berkas.
- **Waktu Respons:** <2 detik per pasien.
- **Aktor Resmi:** Ahli Gizi / Nutrisionis, Juru Masak, Admin, dan SIMPUS/RME.
- **Pengujian:** Black-box 7 modul, k-fold cross-validation 5 & 10 fold, blind test ahli gizi pada 30–50 sampel baru.

## Keputusan Teknologi
| Bagian | Pilihan | Status |
|---|---|---|
| Web dan backend | Laravel (PHP), versi stabil terbaru, dipin saat inisialisasi proyek | Diputuskan |
| Basis data | MySQL 8 (InnoDB, utf8mb4) | Diputuskan |
| Antarmuka | Blade + Livewire + Alpine + Tailwind CSS (Vite) | Rekomendasi |
| Layanan algoritma | Python 3.11+, FastAPI, internal (hanya C4.5: latih, prediksi, evaluasi) | Rekomendasi |
| Lapis 2 (Harris-Benedict, siklus menu, alergen) | Dikerjakan di Laravel | Rekomendasi |
| Autentikasi | Sesi cookie (web), token Sanctum (`/api/v1`), bcrypt rounds ≥ 12 | Rekomendasi |
| Deploy | Docker Compose (nginx, php-fpm, MySQL, layanan ML) | Rekomendasi |

## Struktur Repositori (Rencana)
```
nutricare/
  AGENTS.md
  docs/            # dokumen perancangan (sumber kebenaran)
  plans/           # rencana kerja
  web/             # aplikasi Laravel (Actions, Enums, Models, Livewire, Services)
  ml-service/      # layanan Python C4.5 (c45, preprocessing, api, tests)
  research/        # skrip penelitian: CV 5 & 10 fold, pembanding
  data/            # data sintetis/anonim saja
  docker-compose.yml
```

## Perintah Verifikasi (Sesuaikan Setelah Proyek Diinisialisasi)
- Laravel: `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`
- Layanan ML: `pytest`, `ruff check .`, `mypy .`
- Seluruh perintah di atas harus hijau sebelum commit atau rilis.

## Core Rules for Agents
1. **Spec-Driven Development:** Patuhi spesifikasi di direktori `docs/`.
2. **Always Run Tests:** Jalankan pengujian sebelum membuat commit atau merilis perubahan kode.
3. **Code Style & Cleanliness:** Hindari komentar generik yang tidak perlu, tulis kode modular dan bersih. Satu tanggung jawab per berkas, satu kelas Action per kasus penggunaan, pola yang sama untuk pekerjaan sejenis.
4. **Human-in-the-Loop:** Pertahankan prinsip kendali pakar oleh Ahli Gizi. Hasil C4.5 selalu berstatus rekomendasi sampai disetujui.
5. **Skema Terkunci:** Jangan menambah tabel di luar 5 tabel ERD tanpa keputusan tertulis. Siklus menu, log audit, dan data evaluasi tetap berupa berkas.
6. **Kelas Diet Tertutup:** Kelas diet hanya berasal dari enum `KelasDiet`; nilai di luar label diet sah ditolak di batas sistem.
7. **Modul Algoritma Murni:** Modul C4.5 tidak mengimpor kode web atau basis data, sehingga skrip penelitian dan layanan memakai kode yang sama.
8. **Privasi Data:** Data pasien asli tidak boleh masuk repositori; gunakan data anonim atau sintetis. Log audit hanya memuat ID dan aksi, bukan data klinis mentah.
9. **Klaim Hasil:** Jangan menyebut 98,3% sebagai akurasi final; selalu sebut sebagai hasil latih awal.
10. **Bukti Selesai:** Setiap klaim "selesai" disertai bukti perintah tes yang dijalankan.
