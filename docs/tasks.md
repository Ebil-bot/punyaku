# Implementation Task List (NutriCare)
# Berdasarkan Dokumen Perancangan & Bab 3 Skripsi (Diurutkan per Fase & Penanda Black-Box 7 Modul)

Teknologi: Laravel + MySQL 8 (diputuskan); layanan algoritma Python, Livewire, dan Sanctum (rekomendasi). Setiap tugas selesai bila perintah verifikasinya hijau dan bukti dicatat. Ukuran tugas: XS/S/M/L.

## Phase 0: Fondasi & Alat
### Fondasi Proyek
- [ ] Task 0.1: Inisialisasi repositori (S).
  - Langkah kerja: Buat struktur `docs/`, `plans/`, `web/` (Laravel), `ml-service/` (Python), `research/`, `data/`, `docker-compose.yml` (nginx, app, mysql, ml-service). Pasang Pint, Larastan, Pest, ruff, mypy, pytest.
  - Kriteria selesai: `docker compose up` berjalan; `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, `pytest`, `ruff check .`, `mypy .` hijau pada proyek kosong.
- [ ] Task 0.2: CI (XS).
  - Langkah kerja: Workflow menjalankan lint, analisis tipe, dan seluruh tes kedua bahasa.
  - Kriteria selesai: Run CI hijau.

## Phase 1: Foundation & Setup
### Modul 1: Autentikasi & Manajemen Pengguna (`pengguna`) [Black-Box Modul 1]
- [ ] Task 1.1: Migrasi dan model `pengguna` (kolom: id, username, password_hash, role [admin, ahli_gizi, juru_masak], created_at) (M).
  - Langkah kerja: Buat migrasi MySQL 8 dengan jalur mundur dan model Eloquent (`$table`, `UPDATED_AT = null`, kolom login `username`, `password_hash`), enum `Peran`, seeder akun uji tiga peran, hashing `bcrypt` dengan `BCRYPT_ROUNDS` ≥ 12.
  - Kriteria selesai: `php artisan migrate:fresh --seed` lalu rollback tanpa galat; akun uji tervalidasi.
- [ ] Task 1.2: Login web (sesi), API (`/api/v1/auth/login`, token Sanctum), dan kelola pengguna dengan RBAC (M).
  - Langkah kerja: Gate/Policy per peran, pembatas percobaan login, pencatatan login ke log audit, redirect dashboard sesuai peran, serta endpoint `/api/v1/users` dengan status nonaktif berbasis berkas `akun_nonaktif.json`.
  - Kriteria selesai: `php artisan test --filter=Auth` hijau; pengguna terautentikasi sesuai peran masing-masing, akun nonaktif ditolak, dan akses terlarang ditolak 403.

## Phase 2: Core Data & Classification
### Modul 2: Manajemen Data Pasien (`pasien`) [Black-Box Modul 2]
- [ ] Task 2.1: Migrasi, model, dan REST API `pasien` (kolom: id, no_rm, nama, usia, jenis_kelamin [L/P], kamar, created_at) (M).
  - Langkah kerja: Buat model database, Form Request, Policy, endpoint `/api/v1/patients` (`GET`, `POST`, `GET /{id}`, `PATCH /{id}`, `GET /{id}/records`), dan layar antrean pasien (Livewire).
  - Kriteria selesai: Data pasien dapat ditambah dan diubah dengan benar; `php artisan test --filter=Pasien` hijau.

### Modul 3: Register Gizi / Rekam Medis Harian (`rekam_medis_harian`) [Black-Box Modul 3]
- [ ] Task 3.1: Migrasi, model, dan endpoint `rekam_medis_harian` (kolom: id, pasien_id, tanggal, diagnosa_medis, kelompok_umur, jenis_kelamin [L/P], hasil_klasifikasi_diet, created_at) (M).
  - Langkah kerja: Endpoint `POST /api/v1/patients/{id}/records` dan formulir register (fitur model C4.5: kelompok umur terisi otomatis dari usia, jenis kelamin [L/P], diagnosa dari daftar baku).
  - Kriteria selesai: Data register gizi tersimpan dan terhubung ke pasien; validasi diagnosa wajib diisi.

### Modul 4: Klasifikasi C4.5 Lapis 1 (`classify_diet_c45`) [Black-Box Modul 4]
- [ ] Task 4.1: Preprocessing dan inti C4.5 di `ml-service` (L).
  - Langkah kerja: Fungsi `normalisasi_diagnosa`, `kelompok_umur`; implementasi C4.5 (entropy, gain ratio, cabang kategorikal, pruning) berbasis dataset register gizi Puskesmas Pragaan (Oktober 2026, 405 baris; 182 sampel latih usia 18–60 tahun). Kelas diet sah: `TKTP`, `Lambung`, `R. Garam`, `R. Serat`, `DM`, serta kombinasinya. Tes unit dengan contoh buku teks.
  - Kriteria selesai: `pytest ml-service/tests/c45` dan `tests/preprocessing` hijau.
- [ ] Task 4.2: Evaluasi dan pembanding penelitian (M).
  - Langkah kerja: Skrip `research/run_cv.py` (stratified CV 5 dan 10 fold, benih tetap, confusion matrix, metrik per kelas); `research/compare_baseline.py` (pembanding entropy scikit-learn dan perbandingan aturan hasil ekspor dengan aturan referensi `classify_diet_c45` di LLD).
  - Kriteria selesai: Hasil CV 5-fold dan 10-fold dapat diulang dan dilaporkan, dibandingkan terhadap hasil latih awal 98,3% (bukan akurasi final).
- [ ] Task 4.3: Layanan ML internal (M).
  - Langkah kerja: FastAPI dengan `POST /predict`, `/train`, `/evaluate`, `GET /model`, token bersama, model berversi.
  - Kriteria selesai: `pytest ml-service/tests/api` hijau.
- [ ] Task 4.4: Klasifikasi dari Laravel (M).
  - Langkah kerja: `KlienLayananMl`, Action `KlasifikasiDiet`, batas waktu, jalur diet manual saat layanan gagal, pencatatan `processing_ms`.
  - Kriteria selesai: Tes waktu respons inferensi <2 detik dan tes saat layanan ML dimatikan hijau.

## Phase 3: Constraint Filtering & Prescription
### Modul 5: Filter Klinis Lapis 2 (`web/app/Services/Konstrain`) [Black-Box Modul 5]
- [ ] Task 5.1: Harris-Benedict dan sumber siklus menu 10 hari (M).
  - Langkah kerja: `HitungKebutuhanEnergi` (BMR Pria/Wanita sesuai Bab 2.2.3 skripsi dan $TEE = BMR \times AF \times SF$), berkas siklus menu JSON beserta `SumberSiklusMenu` (validasi struktur), seeder contoh, `SIKLUS_MENU_TANGGAL_MULAI`.
  - Kriteria selesai: Tes hitung BMR/TEE dan tes validasi berkas hijau; siklus menu contoh terbaca.
- [ ] Task 5.2: Penapisan menu dan alergen (M).
  - Langkah kerja: `PenapisMenu` dengan pencocokan hari siklus, kelas diet, eliminasi alergen beserta alasan, dan pengurutan kedekatan energi; parameter BB/TB/aktivitas/stres/alergen bersifat sementara (tidak disimpan). (Catatan: Toleransi kalori $\pm 10\%$ berstatus usulan — belum diputuskan).
  - Kriteria selesai: Sistem berhasil menghasilkan rekomendasi menu harian yang sesuai kebutuhan energi dan bebas alergen, dengan daftar eliminasi dan alasan.

### Modul 6: Resep Menu & Validasi Ahli Gizi (`resep_menu`)
- [ ] Task 6.1: Migrasi, model `resep_menu` (kolom: id, pasien_id, siklus_menu_id, nama_menu, kategori_diet, status_validasi, created_at) dan Action `SetujuiResep` (M).
  - Langkah kerja: Antarmuka dan endpoint `POST /api/v1/prescriptions/{record_id}/validate` bagi Ahli Gizi untuk meninjau dan menyetujui (*human-in-the-loop*); perubahan diet wajib bercatatan dan tercatat di log audit; transaksi tunggal untuk `resep_menu` dan `etiket_saji`.
  - Kriteria selesai: Resep menu tervalidasi tersimpan dengan status `approved`; selisih dengan hasil model terbaca sebagai perubahan pakar.

## Phase 4: Output & Evaluation
### Modul 7: Cetak Etiket Baki Saji (`etiket_saji`) [Black-Box Modul 6]
- [ ] Task 7.1: Migrasi, model `etiket_saji` (kolom: id, pasien_id, resep_menu_id, nomor_kamar, jenis_diet, daftar_menu, status_cetak, created_at) dan modul cetak (M).
  - Langkah kerja: Daftar tiket baki per kamar, tampilan cetak (`@media print`) dengan pita warna per kelas diet, versi monokrom berpola, dan peringatan alergen dicetak tebal (bila ada), serta endpoint `GET /api/v1/etiquette/{patient_id}`, `POST /api/v1/etiquette/{etiket_id}/print`, dan `POST /api/v1/etiquette/print-all`.
  - Kriteria selesai: Label etiket baki tercetak dengan akurat dalam waktu <2 detik; hanya etiket `ready` yang dapat dicetak.

### Modul 8: Laporan & Evaluasi Kinerja [Black-Box Modul 7]
- [ ] Task 8.1: Modul evaluasi model dan laporan gizi bulanan (M).
  - Langkah kerja: Halaman laporan rekap gizi, visualisasi *confusion matrix* dan metrik per kelas, tampilan CV 5 dan 10 fold dari berkas data evaluasi.
  - Kriteria selesai: Metrik evaluasi tersaji dalam laporan sistem.
- [ ] Task 8.2: Pencatatan blind test ahli gizi (S).
  - Langkah kerja: Formulir dan endpoint pencatatan 30–50 sampel baru (hasil sistem, keputusan ahli gizi, kesesuaian), disimpan sebagai berkas data evaluasi.
  - Kriteria selesai: Rekap blind test tersaji dalam laporan.
- [ ] Task 8.3: Suite black-box 7 modul (M).
  - Langkah kerja: Tes otomatis per modul sesuai TEST_PLAN dan rekap hasilnya.
  - Kriteria selesai: Seluruh metrik pengujian tersaji dalam laporan sistem.

## Phase 5: Penyelesaian
### Antarmuka dan Rilis
- [ ] Task 9.1: Layar sesuai WIREFRAME (L, dipecah per layar: antrean, lembar pasien, daftar baki, siklus menu, evaluasi, pengguna).
  - Kriteria selesai: Alur register sampai cetak berjalan di tiap peran dan lulus tes alur.
- [ ] Task 9.2: Deploy dan pengerasan (M).
  - Langkah kerja: Docker Compose produksi, HTTPS di Nginx, cadangan harian `mysqldump` dan berkas data, uji pemulihan.
  - Kriteria selesai: Pemulihan cadangan berhasil diuji; layanan ML tidak terbuka ke luar.
