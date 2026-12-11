# Entity-Relationship Diagram (ERD) & Kamus Data
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. ERD Mermaid (5 Tabel Sesuai Bab 3 Skripsi)

```mermaid
erDiagram
    pengguna {
        int id PK
        string username
        string password_hash
        string role
        datetime created_at
    }

    pasien {
        int id PK
        string no_rm
        string nama
        int usia
        string jenis_kelamin
        string kamar
        datetime created_at
    }

    rekam_medis_harian {
        int id PK
        int pasien_id FK
        date tanggal
        string diagnosa_medis
        string kelompok_umur
        string jenis_kelamin
        string hasil_klasifikasi_diet
        datetime created_at
    }

    resep_menu {
        int id PK
        int pasien_id FK
        int siklus_menu_id
        string nama_menu
        string kategori_diet
        string status_validasi
        datetime created_at
    }

    etiket_saji {
        int id PK
        int pasien_id FK
        int resep_menu_id FK
        string nomor_kamar
        string jenis_diet
        string daftar_menu
        string status_cetak
        datetime created_at
    }

    pasien ||--o{ rekam_medis_harian : "memiliki"
    pasien ||--o{ resep_menu : "menerima"
    pasien ||--o{ etiket_saji : "dicetak_untuk"
    resep_menu ||--o| etiket_saji : "menghasilkan"
```

Catatan: tabel `pengguna` berdiri sendiri (tidak ada kunci asing dari tabel lain). Siapa yang melakukan suatu aksi dicatat di log audit berbasis berkas, bukan di kolom.

## 2. Kamus Data (Data Dictionary) — MySQL 8, InnoDB, utf8mb4

### 2.1 Tabel `pengguna`
Menyimpan akun pengguna sistem beserta hak akses berbasis peran (RBAC: Admin, Ahli Gizi, Juru Masak).
| No | Nama Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|---|
| 1 | `id` | INT | Primary Key, Auto Increment | ID unik pengguna |
| 2 | `username` | VARCHAR(50) | Unique, Not Null | Nama pengguna untuk login |
| 3 | `password_hash` | VARCHAR(255) | Not Null | Hash password (bcrypt, salt rounds ≥ 12) |
| 4 | `role` | VARCHAR(30) | Not Null | Peran pengguna (admin, ahli_gizi, juru_masak) |
| 5 | `created_at` | TIMESTAMP | Default CURRENT_TIMESTAMP | Waktu pembuatan akun |

### 2.2 Tabel `pasien`
Menyimpan data identitas dasar pasien rawat inap Puskesmas Pragaan.
| No | Nama Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|---|
| 1 | `id` | INT | Primary Key, Auto Increment | ID unik pasien |
| 2 | `no_rm` | VARCHAR(30) | Unique, Not Null | Nomor Rekam Medis pasien |
| 3 | `nama` | VARCHAR(100) | Not Null | Nama lengkap pasien |
| 4 | `usia` | INT | Not Null | Usia pasien dalam tahun |
| 5 | `jenis_kelamin` | ENUM('L','P') | Not Null | Jenis kelamin pasien (Laki-laki [L] dan Perempuan [P]) |
| 6 | `kamar` | VARCHAR(50) | Not Null | Nomor kamar / bangsal rawat inap |
| 7 | `created_at` | TIMESTAMP | Default CURRENT_TIMESTAMP | Waktu pendaftaran pasien |

### 2.3 Tabel `rekam_medis_harian`
Menyimpan data register gizi / rekam medis harian beserta fitur model C4.5 dan hasil klasifikasi diet sah.
| No | Nama Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|---|
| 1 | `id` | INT | Primary Key, Auto Increment | ID unik rekam medis |
| 2 | `pasien_id` | INT | Foreign Key (`pasien.id`), Not Null | Referensi ke tabel pasien |
| 3 | `tanggal` | DATE | Not Null | Tanggal pencatatan register |
| 4 | `diagnosa_medis` | VARCHAR(150) | Not Null | Diagnosa utama/komorbid pasien (dipilih dari daftar baku; dinormalisasi menjadi token saat klasifikasi) |
| 5 | `kelompok_umur` | VARCHAR(20) | Not Null | Kelompok umur (<35 / 35–55 / >55), terisi otomatis dari usia |
| 6 | `jenis_kelamin` | CHAR(1) | Not Null, nilai 'L' atau 'P' | Jenis kelamin pasien |
| 7 | `hasil_klasifikasi_diet`| VARCHAR(100)| Nullable | Kelas diet hasil model (TKTP, Lambung, R. Garam, R. Serat, DM & kombinasinya) |
| 8 | `created_at` | TIMESTAMP | Default CURRENT_TIMESTAMP | Waktu pencatatan |

### 2.4 Tabel `resep_menu`
Menyimpan rekomendasi menu makanan hasil penapisan siklus menu dapur dan validasi Ahli Gizi. Satu baris mewakili satu paket menu pasien untuk satu hari.
| No | Nama Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|---|
| 1 | `id` | INT | Primary Key, Auto Increment | ID unik resep menu |
| 2 | `pasien_id` | INT | Foreign Key (`pasien.id`), Not Null | Referensi ke pasien |
| 3 | `siklus_menu_id` | INT | Not Null | ID entri pada berkas siklus menu 10 hari (bukan tabel) |
| 4 | `nama_menu` | VARCHAR(150) | Not Null | Nama paket menu direkomendasikan |
| 5 | `kategori_diet` | VARCHAR(100) | Not Null | Diet final (setelah validasi Ahli Gizi) |
| 6 | `status_validasi` | VARCHAR(30) | Default 'pending' | Status validasi oleh Ahli Gizi (pending, approved) |
| 7 | `created_at` | TIMESTAMP | Default CURRENT_TIMESTAMP | Waktu pembuatan resep |

### 2.5 Tabel `etiket_saji`
Menyimpan data label etiket baki saji makanan untuk juru masak (output utama sistem).
| No | Nama Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|---|
| 1 | `id` | INT | Primary Key, Auto Increment | ID unik etiket |
| 2 | `pasien_id` | INT | Foreign Key (`pasien.id`), Not Null | Referensi ke pasien |
| 3 | `resep_menu_id` | INT | Foreign Key (`resep_menu.id`), Unique, Not Null | Referensi ke resep menu tervalidasi (satu resep menghasilkan paling banyak satu etiket) |
| 4 | `nomor_kamar` | VARCHAR(50) | Not Null | Nomor kamar / bangsal |
| 5 | `jenis_diet` | VARCHAR(100) | Not Null | Kelas diet sah pasien |
| 6 | `daftar_menu` | TEXT | Not Null | Daftar komponen menu dalam etiket (larik JSON sebagai teks) |
| 7 | `status_cetak` | VARCHAR(30) | Default 'ready' | Status cetak label (ready, printed) |
| 8 | `created_at` | TIMESTAMP | Default CURRENT_TIMESTAMP | Waktu pembuatan etiket |

## 3. Keputusan atas Celah ERD (Tanpa Tabel Baru)
Skema tetap 5 tabel. Hal yang tidak tertampung pada 5 tabel diputuskan sebagai berikut (berkas data atau logika aplikasi):

| Celah | Keputusan |
|---|---|
| Alergen dan antropometri (BB, TB, faktor aktivitas, faktor stres) untuk Lapis 2 dan Harris-Benedict | Parameter sementara pada saat proses; tidak disimpan ke tabel. Hasil akhirnya tercermin pada `resep_menu` dan `daftar_menu` serta peringatan alergen pada cetakan etiket |
| Siklus menu 10 hari | Berkas data JSON terkelola; `siklus_menu_id` merujuk ke ID entri di berkas. Struktur entri ada di LLD |
| Status aktif/nonaktif akun `pengguna` (US-102) | Tabel `pengguna` tidak ditambah kolom; daftar `user_id` nonaktif disimpan pada berkas terkelola (`akun_nonaktif.json`) dan perubahan dicatat di log audit |
| Waktu cetak (`printed_at`) pada `etiket_saji` | Tidak ada kolom `printed_at` di tabel; API membaca timestamp entri `print` terakhir untuk `etiket_id` tersebut dari log audit (bernilai `null` bila status masih `ready`) |
| Pencocokan `rekam_medis_harian` ↔ `resep_menu` untuk jejak perubahan diet | `resep_menu` tidak menyimpan FK `rekam_medis_harian_id`; saat validasi (`POST /api/v1/prescriptions/{record_id}/validate`), pencocokan dilakukan per `(pasien_id, tanggal)` dan pasangan `record_id` ↔ `resep_menu_id` dicatat di log audit validasi |
| Audit trail (NFR-02) | Log berkas kanal `audit` dengan rotasi harian; hanya ID, aksi, waktu, dan pelaku |
| Data evaluasi dan blind test | Berkas JSON/CSV di penyimpanan aplikasi |
| Perubahan diet oleh pakar | Dibaca dari selisih `rekam_medis_harian.hasil_klasifikasi_diet` dan `resep_menu.kategori_diet` (dipadankan lewat `(pasien_id, tanggal)` / log audit validasi); alasan ada di log audit |

## 4. Catatan Implementasi MySQL 8 dan Laravel (Usulan)
- **Mesin dan karakter:** InnoDB, utf8mb4.
- **Kunci asing:** `ON DELETE RESTRICT` agar riwayat gizi tidak hilang tanpa sengaja.
- **Indeks tambahan:** `rekam_medis_harian(pasien_id, tanggal)`, `etiket_saji(status_cetak)`, `resep_menu(pasien_id, status_validasi)`.
- **Nilai terbatas:** gunakan `CHECK` (MySQL 8.0.16+) atau enum PHP untuk `jenis_kelamin`, `role`, `status_validasi`, dan `status_cetak`.
- **Penyesuaian Eloquent:** tetapkan `$table` pada setiap model (nama tabel Indonesia); nonaktifkan `updated_at` (`UPDATED_AT = null`) karena ERD hanya memiliki `created_at`; model `pengguna` memakai kolom `username` dan `password_hash` (sesuaikan model autentikasi).
- **Migrasi:** setiap migrasi memiliki jalur mundur (`down`); data awal (akun uji, siklus menu contoh) lewat seeder.
