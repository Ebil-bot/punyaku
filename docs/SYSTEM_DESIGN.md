# System Design Document (SDD)
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. System Architecture Overview
NutriCare mengadopsi **Dual-Stage Architecture (Arsitektur Dua Lapis)** pada **monolit modular Laravel** dengan satu layanan algoritma Python internal:
- **Presentation Tier:** Frontend web (Blade, Livewire, Alpine, Tailwind CSS) dengan antarmuka berbeda per peran.
- **Application Tier:** Laravel menangani logika bisnis, REST API (`/api/v1`), autentikasi/RBAC, mesin penapisan konstrain (Lapis 2), dan pemanggilan layanan algoritma dengan waktu respons <2 detik per pasien. Layanan ML (Python/FastAPI) menjalankan C4.5 (Lapis 1).
- **Data Tier:** MySQL 8 dengan 5 tabel utama sesuai ERD Bab 3, ditambah berkas data (siklus menu, log audit, model, data evaluasi).

Status teknologi: Laravel dan MySQL diputuskan; komponen lain adalah rekomendasi (lihat TRD).

## 2. Dual-Stage Processing Pipeline
```
[Data Register Gizi Puskesmas Pragaan]
  (Oktober 2026, 405 baris total, sampel latih 182 baris usia 18–60 tahun)
         │
         ▼
[Lapis 1: C4.5 Decision Tree Classifier]   (Layanan ML)
  - Fitur Model: Kelompok Umur, Jenis Kelamin, Diagnosa
  - Kelas Diet Sah: TKTP, Lambung, R. Garam, R. Serat, DM & kombinasinya
  - Keluaran: kelas diet + rule path + waktu proses
         │
         ▼
[Lapis 2: Constraint-Based Filtering]       (Laravel)
  - Kebutuhan energi (Harris-Benedict) dari parameter sementara
  - Pencocokan Siklus Menu Dapur 10 hari
  - Eliminasi Alergen Pasien (dengan alasan)
         │
         ▼
[Expert Validation (Human-in-the-Loop oleh Ahli Gizi)]
  - Setujui atau ubah diet/menu (ubahan wajib bercatatan, tercatat di log audit)
         │
         ▼
[Final Menu Recommendation & Cetak Etiket Saji (etiket_saji)]
```

## 3. Database Schema Design (ERD Bab 3 - 5 Tabel Utama, MySQL 8)
Sesuai rancangan skripsi, basis data terdiri dari 5 tabel berpenamaan bahasa Indonesia (rincian di ERD.md):

1. **`pengguna`:** Menyimpan data akun dan hak akses RBAC (Admin, Ahli Gizi, Juru Masak).
   - Kolom: `id`, `username`, `password_hash`, `role`, `created_at`
2. **`pasien`:** Menyimpan identitas dasar pasien rawat inap.
   - Kolom: `id`, `no_rm`, `nama`, `usia`, `jenis_kelamin`, `kamar`, `created_at`
3. **`rekam_medis_harian`:** Menyimpan data register gizi / rekam medis harian (fitur model: kelompok umur, jenis kelamin, diagnosa).
   - Kolom: `id`, `pasien_id`, `tanggal`, `diagnosa_medis`, `kelompok_umur`, `jenis_kelamin`, `hasil_klasifikasi_diet`, `created_at`
4. **`resep_menu`:** Menyimpan resep menu hasil penapisan dan validasi; satu baris mewakili satu paket menu pasien per hari.
   - Kolom: `id`, `pasien_id`, `siklus_menu_id`, `nama_menu`, `kategori_diet`, `status_validasi`, `created_at`
5. **`etiket_saji`:** Menyimpan data cetak label etiket baki saji makanan untuk juru masak (output utama sistem).
   - Kolom: `id`, `pasien_id`, `resep_menu_id`, `nomor_kamar`, `jenis_diet`, `daftar_menu`, `status_cetak`, `created_at`

### 3.1 Penyimpanan Berbasis Berkas (Tanpa Tabel Baru)
| Data | Bentuk | Keterangan |
|---|---|---|
| Siklus menu 10 hari | Berkas JSON terkelola | `resep_menu.siklus_menu_id` merujuk ke ID entri pada berkas ini; diperbarui lewat unggah tervalidasi |
| Daftar akun nonaktif | Berkas JSON terkelola (`akun_nonaktif.json`) | Menyimpan ID pengguna yang dinonaktifkan oleh Admin tanpa menambah kolom di tabel `pengguna` |
| Log audit | Berkas log kanal `audit`, rotasi harian | Memuat ID, aksi, waktu, pelaku, pasangan `record_id` ↔ `resep_menu_id`, dan timestamp cetak (`printed_at`); bukan data klinis mentah |
| Model C4.5 | Berkas JSON berversi di layanan ML | Ditulis saat latih ulang |
| Data evaluasi dan blind test | Berkas JSON/CSV di penyimpanan aplikasi | Hasil CV, confusion matrix, blind test, dan rekap black-box |

### 3.2 Parameter Sementara
Berat badan, tinggi badan, faktor aktivitas, faktor stres (opsional, default 1.0), dan alergen diisi saat proses Lapis 2 dan tidak dipersistenkan di 5 tabel. Hasil akhirnya tercermin pada `resep_menu`, `daftar_menu` etiket, serta peringatan alergen tercetak tebal pada etiket sesi cetak tersebut.

### 3.3 Jejak Perubahan Diet oleh Pakar
Perubahan diet oleh Ahli Gizi dapat ditelusuri tanpa kolom tambahan: `rekam_medis_harian.hasil_klasifikasi_diet` menyimpan hasil model, sedangkan `resep_menu.kategori_diet` menyimpan diet final. Keduanya dipadankan per `(pasien_id, tanggal)` serta dicatat pasangannya (`record_id` ↔ `resep_menu_id`) di log audit validasi. Bila keduanya berbeda, diet telah diubah pakar; catatan alasan ada di log audit. Data ini dipakai untuk analisis blind test.

## 4. Security & Compliance
- **Authentication:** Password hashing bcrypt (salt rounds ≥ 12); sesi web berbasis cookie `HttpOnly`/`Secure`, API memakai token Bearer (Sanctum). Percobaan login dibatasi.
- **Authorization:** Role-Based Access Control (RBAC) di sisi server membatasi akses juru masak hanya ke daftar baki dan cetak etiket, sementara ahli gizi mengakses asesmen dan validasi, dan admin mengelola pengguna dan siklus menu.
- **Data Privacy:** Data pasien asli tidak masuk repositori; data uji anonim atau sintetis. Log audit tidak memuat data klinis mentah.
- **Service Isolation:** Layanan ML hanya dapat dijangkau dari jaringan internal kontainer dengan token bersama.

## 5. Reliability & Performance
- Model C4.5 dimuat di layanan ML sekali saat menyala; prediksi per pasien jauh di bawah batas.
- Anggaran waktu usulan: prediksi ≤ 500 ms, penapisan Lapis 2 ≤ 500 ms, penyimpanan dan render ≤ 500 ms, sisa sebagai cadangan, total <2 detik. Waktu nyata diukur pada setiap permintaan.
- Bila layanan ML gagal, jalur diet manual oleh Ahli Gizi menjaga kerja klinis tetap berjalan.
- Cadangan harian basis data dan berkas data; pemulihan diuji sebelum rilis.

## 6. Deployment
Docker Compose: `nginx`, `app` (php-fpm), `mysql`, `ml-service`. Konfigurasi lewat variabel lingkungan; rahasia tidak di-commit.
