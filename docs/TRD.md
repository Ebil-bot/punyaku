# Technical Requirements Document (TRD)
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. Technology Stack
| Lapisan | Pilihan | Status | Catatan |
|---|---|---|---|
| Bahasa & framework web | PHP dengan Laravel (versi stabil terbaru, dipin saat inisialisasi) | Diputuskan | Autentikasi, validasi, ORM, migrasi, penjadwal tersedia bawaan |
| Basis data | MySQL 8 (InnoDB, utf8mb4) dengan Eloquent ORM dan migrasi Laravel | Diputuskan | 5 tabel ERD Bab 3 |
| Antarmuka | Blade, Livewire, Alpine, Tailwind CSS (via Vite) | Rekomendasi | Tanpa SPA terpisah; gaya cetak untuk etiket |
| Layanan algoritma | Python 3.11+, FastAPI, NumPy, Pandas | Rekomendasi | C4.5 buatan sendiri; scikit-learn hanya sebagai pembanding penelitian |
| Autentikasi | Sesi cookie (web), token Sanctum (`/api/v1`), bcrypt salt rounds ≥ 12 | Rekomendasi | Pengganti JWT yang bawaan Laravel |
| Pengujian | Pest (Laravel), pytest (layanan ML), Playwright (alur cetak) | Rekomendasi | |
| Kualitas kode | Laravel Pint, Larastan/PHPStan, ruff, mypy | Rekomendasi | |
| Deployment | Docker, Docker Compose, Nginx reverse proxy | Rekomendasi | Laravel Sail untuk pengembangan |
| CI | GitHub Actions | Rekomendasi | Lint, tipe, tes kedua bahasa |

## 2. Keputusan Basis Data: MySQL 8 (bukan Supabase)
- Kamus data ERD sudah memakai tipe MySQL (`ENUM`, `AUTO_INCREMENT`, `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`); Supabase berbasis PostgreSQL sehingga skema perlu diterjemahkan.
- Laravel mengurus autentikasi, peran, dan API sendiri, sehingga fitur khas Supabase (Auth, API otomatis, Realtime) tidak terpakai.
- Sistem tetap harus berjalan saat internet Puskesmas terganggu; basis data lokal tidak bergantung pada koneksi.
- Data rekam medis adalah data kesehatan yang sensitif; penempatannya di layanan cloud memerlukan persetujuan dan ketentuan dari pihak Puskesmas/Dinkes. Selama pengembangan dipakai data anonim atau sintetis.
- Cadangan cukup dengan `mysqldump` terjadwal tanpa biaya langganan. Migrasi Laravel tidak mengikat ke satu mesin basis data, sehingga demo online dengan data sintetis tetap dimungkinkan bila diperlukan.

## 3. Arsitektur Runtime (Docker Compose)
| Kontainer | Fungsi | Terbuka ke luar |
|---|---|---|
| `nginx` | Reverse proxy dan HTTPS | Ya |
| `app` | php-fpm menjalankan Laravel | Tidak (via nginx) |
| `mysql` | Basis data MySQL 8 | Tidak |
| `ml-service` | FastAPI C4.5 (latih, prediksi, evaluasi) | Tidak (jaringan internal saja) |

Laravel memanggil `ml-service` lewat HTTP JSON internal dengan header token bersama dan batas waktu (usulan 1 detik).

## 4. Infrastructure & Deployment Requirements (Usulan)
- **Server Minimum Specs:**
  - CPU: 2 Cores
  - RAM: 4 GB
  - Storage: 20 GB SSD
- **Operating System:** Ubuntu Server 22.04 LTS / Debian 12 / Windows Server (dengan dukungan kontainer)
- **Alternatif bila kontainer tidak memungkinkan:** latih model di Python, ekspor pohon ke JSON, dan Laravel menelusuri pohon itu sendiri tanpa layanan Python saat berjalan. Konsekuensi: modul evaluasi hanya menampilkan hasil yang sudah dihitung.
- **Waktu Respons Sistem:** <2 detik per pasien.

## 5. Anggaran Waktu Respons (Usulan)
| Tahap | Anggaran |
|---|---|
| Panggilan prediksi C4.5 (layanan ML) | ≤ 500 ms |
| Penapisan Lapis 2 (Harris-Benedict, siklus menu, alergen) | ≤ 500 ms |
| Penulisan basis data dan render respons | ≤ 500 ms |
| Cadangan (jaringan, variasi) | ≤ 500 ms |
| **Total** | **< 2000 ms** |

Waktu proses nyata diukur pada setiap permintaan klasifikasi, ditampilkan di antarmuka, dan dicatat di log aplikasi.

## 6. Konfigurasi Lingkungan (Variabel)
`APP_KEY`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `BCRYPT_ROUNDS` (≥ 12), `ML_SERVICE_URL`, `ML_SERVICE_TOKEN`, `ML_TIMEOUT_MS` (usulan 1000), `SIKLUS_MENU_TANGGAL_MULAI` (tanggal awal siklus 10 hari), `LOG_CHANNEL`. Rahasia hanya di berkas lingkungan dan tidak di-commit.

## 7. Data Storage & Backup
- Backup otomatis basis data harian menggunakan `mysqldump` melalui penjadwal Laravel atau cron; retensi (usulan 14 hari).
- Backup berkas data (siklus menu, model C4.5 berversi, data evaluasi) bersamaan dengan basis data.
- Enkripsi sandi menggunakan bcrypt dengan salt rounds ≥ 12.
- Pencatatan log aktivitas (*audit trail*) berbasis berkas pada kanal `audit` yang dirotasi harian; hanya memuat ID, aksi, dan waktu, tanpa data klinis mentah.
- Migrasi basis data wajib memiliki jalur mundur (`down`).

## 8. Security Requirements
- Cookie sesi `HttpOnly`, `Secure`, `SameSite=Lax`; perlindungan CSRF aktif.
- Pembatas percobaan login (usulan 5 percobaan per menit per akun/IP).
- Otorisasi per peran di sisi server (Gate dan Policy); tombol yang tidak diizinkan tidak ditampilkan tetapi tidak diandalkan sebagai pengaman.
- Layanan ML tidak diekspos ke jaringan luar dan menolak permintaan tanpa token bersama.
- Data pasien asli tidak masuk repositori; data uji anonim atau sintetis.

## 9. Kualitas Kode & Pengujian
- Format dan analisis statis otomatis (Pint, PHPStan/Larastan, ruff, mypy) dijalankan di CI.
- Tes otomatis per modul black-box, tes unit C4.5 dengan contoh buku teks, tes waktu respons, dan tes saat layanan ML tidak tersedia.
- Hasil CV 5-fold dan 10-fold dapat diulang (benih acak tetap, data dan versi kode dicatat).
