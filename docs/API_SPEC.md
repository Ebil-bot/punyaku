# API Specification
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## Base URL
`http://localhost:8000/api/v1` (pengembangan; produksi memakai HTTPS di balik Nginx)

## Authentication
Semua endpoint kecuali `/api/v1/auth/login` memerlukan Header `Authorization: Bearer <TOKEN>`. Token diterbitkan oleh Laravel Sanctum (pengganti JWT; antarmuka web memakai sesi cookie). Percobaan login dibatasi lajunya.

## Hak Akses per Peran
| Kelompok Endpoint | ahli_gizi | juru_masak | admin |
|---|---|---|---|
| Auth (`/auth/*`) | Ya | Ya | Ya |
| Pasien dan register (`/patients*`) | Ya | Tidak | Ya (lihat/tambah) |
| Preskripsi (`/prescriptions/*`) | Ya | Tidak | Tidak |
| Siklus menu (`/menu-cycle`) | Ya | Tidak | Ya |
| Etiket (`/etiquette*`) | Lihat | Ya (lihat dan cetak) | Tidak |
| Evaluasi (`/evaluation/*`) | Ya | Tidak | Ya |
| Pengguna (`/users*`) | Tidak | Tidak | Ya |

## Format Galat (Satu Bentuk untuk Semua Endpoint)
```json
{
  "error": {
    "code": "validation_failed",
    "message": "Diagnosa belum dipilih.",
    "details": { "diagnosa_medis": ["Wajib diisi"] }
  }
}
```
| HTTP | `code` | Keterangan |
|---|---|---|
| 401 | `unauthenticated` | Token/sesi tidak valid |
| 403 | `forbidden` | Peran tidak berhak |
| 404 | `not_found` | Sumber daya tidak ada |
| 422 | `validation_failed`, `menu_cycle_invalid` | Input atau berkas tidak valid |
| 429 | `too_many_attempts` | Batas percobaan login terlampaui |
| 503 | `ml_service_unavailable` | Layanan klasifikasi tidak tersedia; gunakan diet manual |

---

## 1. Authentication Endpoints

### POST `/api/v1/auth/login`
- **Description:** Autentikasi pengguna dan mendapatkan token akses.
- **Request Body:**
  ```json
  {
    "username": "nutrisionis_pragaan",
    "password": "securepassword123"
  }
  ```
- **Response (200 OK):**
  ```json
  {
    "access_token": "1|abc123...",
    "token_type": "bearer",
    "role": "ahli_gizi"
  }
  ```

### POST `/api/v1/auth/logout`
- **Description:** Mencabut token aktif. **Response (204 No Content).**

---

## 2. Patient & Register Gizi Endpoints

### GET `/api/v1/patients`
- **Description:** Mengambil daftar seluruh pasien rawat inap.
- **Response (200 OK):**
  ```json
  [
    {
      "id": 1,
      "no_rm": "RM-2026-001",
      "nama": "Siti Aminah",
      "usia": 45,
      "jenis_kelamin": "P",
      "kamar": "Melati 3A"
    }
  ]
  ```

### POST `/api/v1/patients`
- **Description:** Mendaftarkan pasien rawat inap (tabel `pasien`).
- **Request Body:**
  ```json
  { "no_rm": "RM-2026-001", "nama": "Siti Aminah", "usia": 45, "jenis_kelamin": "P", "kamar": "Melati 3A" }
  ```
- **Response (201 Created):** objek pasien seperti pada daftar di atas.

### GET `/api/v1/patients/{id}`
- **Description:** Mengambil detail satu pasien rawat inap. **Response (200 OK):** objek pasien.

### PATCH `/api/v1/patients/{id}`
- **Description:** Memperbarui data dasar pasien (mis. `nama`, `usia`, `jenis_kelamin`, `kamar`). `no_rm` tetap unik. **Response (200 OK):** objek pasien terbarui.

### GET `/api/v1/patients/{id}/records`
- **Description:** Mengambil riwayat register gizi (`rekam_medis_harian`) milik pasien, diurutkan dari tanggal terbaru.

### POST `/api/v1/patients/{id}/records`
- **Description:** Menambah data register gizi / rekam medis harian (`rekam_medis_harian`) dengan fitur model C4.5 (kelompok umur, jenis kelamin, diagnosa). `kelompok_umur` boleh dikosongkan dan akan diturunkan dari usia pasien.
- **Request Body:**
  ```json
  {
    "tanggal": "2026-10-06",
    "kelompok_umur": "35–55",
    "jenis_kelamin": "P",
    "diagnosa_medis": "DM + HT"
  }
  ```
- **Response (201 Created):**
  ```json
  {
    "record_id": 12,
    "status": "success",
    "message": "Data register gizi berhasil disimpan"
  }
  ```

### POST `/api/v1/patients/import` *(Draft — menunggu format final SIMPUS/RME)*
- **Description:** Mengunggah berkas CSV/Excel register gizi dari SIMPUS/RME secara bertahap. Baris valid masuk ke `pasien` dan `rekam_medis_harian`; baris invalid ditolak dengan rincian nomor baris.

---

## 3. Dual-Stage Classification & Menu Selection Endpoints (<2 detik)

### POST `/api/v1/prescriptions/generate/{record_id}`
- **Description:** Menjalankan klasifikasi C4.5 dan penapisan menu berbasis konstrain untuk rekam medis tertentu dalam waktu <2 detik. Parameter di body bersifat **sementara** dan tidak disimpan ke 5 tabel.
- **Request Body (opsional):**
  ```json
  {
    "berat_badan_kg": 62,
    "tinggi_badan_cm": 155,
    "faktor_aktivitas": 1.2,
    "faktor_stres": 1.0,
    "alergen": ["kacang", "udang"]
  }
  ```
  *(Catatan: `faktor_stres` opsional dengan default `1.0` sesuai formula $TEE = BMR \times AF \times SF$).*
- **Response (200 OK):**
  ```json
  {
    "record_id": 12,
    "processing_ms": 812,
    "stage_1_classification": {
      "predicted_diet_class": "DM + R. Garam",
      "rule_path": ["Diagnosa: DM + HT", "Kelompok Umur: 35–55"]
    },
    "stage_2_constraint_filter": {
      "energy_target_kcal": 1650,
      "recommended_menus": [
        {
          "menu_id": 104,
          "menu_name": "Menu Tim DM + R. Garam (Contoh Dummy)",
          "category_diet": "DM + R. Garam"
        }
      ],
      "eliminated_menus": [
        { "menu_id": 107, "menu_name": "Bubur Kacang Hijau (Contoh Dummy)", "reason": "Mengandung kacang (alergen pasien)" }
      ],
      "warnings": []
    }
  }
  ```
- **Catatan:** `menu_id` sama dengan `siklus_menu_id` (ID entri pada berkas siklus menu). Bila layanan klasifikasi gagal, respons 503 `ml_service_unavailable`.

### POST `/api/v1/prescriptions/{record_id}/validate`
- **Description:** Validasi Ahli Gizi (*human-in-the-loop*). Menyimpan `resep_menu` (`approved`) dan membuat `etiket_saji` (`ready`) dalam satu transaksi.
- **Request Body:**
  ```json
  {
    "diet_final": "DM + R. Garam",
    "alasan_perubahan": null,
    "menu_id": 104
  }
  ```
  `alasan_perubahan` wajib diisi bila `diet_final` berbeda dari hasil model.
- **Response (201 Created):**
  ```json
  { "resep_menu_id": 31, "etiket_id": 31, "status_validasi": "approved", "status_cetak": "ready" }
  ```

---

## 4. Menu Cycle Endpoints

### GET `/api/v1/menu-cycle`
- **Description:** Mengambil siklus menu 10 hari aktif beserta komposisi bahan. **Response (200 OK):** isi berkas siklus menu (lihat LLD 2.4).

### PUT `/api/v1/menu-cycle`
- **Description:** Mengganti siklus menu aktif dengan berkas JSON yang diunggah. Struktur divalidasi dahulu; bila tidak valid, ditolak 422 `menu_cycle_invalid` dan data aktif tidak berubah. Perubahan dicatat di log audit.

---

## 5. Etiquette Printing Endpoints

### GET `/api/v1/etiquette/{patient_id}`
- **Description:** Mengambil data label etiket baki saji (`etiket_saji`) aktif terbaru untuk pasien (atau daftar riwayat bila memakai `?all=1`).
- **Response (200 OK):**
  ```json
  {
    "etiket_id": 31,
    "no_rm": "RM-2026-001",
    "nama": "Siti Aminah",
    "nomor_kamar": "Melati 3A",
    "jenis_diet": "DM + R. Garam",
    "daftar_menu": ["Menu Tim DM + R. Garam (Contoh Dummy)", "Sayur Sop (Contoh Dummy)", "Buah Pepaya (Contoh Dummy)"],
    "status_cetak": "ready",
    "printed_at": "2026-10-06T14:30:00Z"
  }
  ```
  `printed_at` diambil dari entri `print` terakhir pada log audit (bernilai `null` selama status `ready`). Bila ada alergen pada sesi proses, tampilan cetak menyertakan peringatan alergen **dicetak tebal** di kartu/etiket.

### GET `/api/v1/etiquette?status=ready&tanggal=2026-10-06`
- **Description:** Daftar etiket berstatus tertentu (opsional filter `tanggal` untuk "Daftar Baki Hari Ini", dikelompokkan per kamar di antarmuka juru masak).

### POST `/api/v1/etiquette/{etiket_id}/print`
- **Description:** Menandai etiket `ready` menjadi `printed` dan mencatat waktu cetak di log audit. Etiket yang sudah `printed` ditolak dengan 422.

### POST `/api/v1/etiquette/print-all`
- **Description:** Menandai seluruh etiket berstatus `ready` pada tanggal berjalan menjadi `printed` dalam satu transaksi (untuk tombol **Cetak semua**). Mengembalikan jumlah dan daftar ID etiket yang dicetak.

---

## 6. Evaluation Endpoints

### GET `/api/v1/evaluation/summary`
- **Description:** Hasil evaluasi tersimpan: CV 5-fold dan 10-fold (hasil latih awal 98,3% dicantumkan sebagai hasil latih awal, bukan akurasi final), confusion matrix, metrik per kelas, rekap black-box 7 modul (dari `blackbox_rekap.json`), dan rekap blind test.

### POST `/api/v1/evaluation/run`
- **Description:** Menjalankan evaluasi CV (`{"folds": 5}` atau `{"folds": 10}`) lewat layanan ML dan menyimpan hasilnya sebagai berkas data evaluasi.

### POST `/api/v1/evaluation/blind-test`
- **Description:** Mencatat satu sampel blind test (30–50 sampel baru): hasil sistem, keputusan Ahli Gizi, dan kesesuaian.

---

## 7. User Management Endpoints (Admin)
- **`GET /api/v1/users`**: Daftar pengguna (`id`, `username`, `role`, `is_active`, `created_at`). Status `is_active` dibaca dari berkas `akun_nonaktif.json`; kata sandi tidak pernah dikembalikan.
- **`POST /api/v1/users`**: Request `{ "username": "dapur_1", "password": "...", "role": "juru_masak" }` -> Response `201 Created` objek pengguna (tanpa `password_hash`).
- **`PATCH /api/v1/users/{id}`**: Request `{ "role": "ahli_gizi", "is_active": false }` -> Mengubah peran dan/atau status aktif pengguna serta mencatat ke log audit.

---

## 8. Internal ML Service API (Tidak Dibuka ke Luar)
Hanya dipanggil oleh Laravel melalui jaringan internal dengan header `X-Internal-Token`. Batas waktu panggilan: usulan 1 detik.

| Endpoint | Request | Response |
|---|---|---|
| `POST /predict` | `{ "kelompok_umur": "35–55", "jenis_kelamin": "P", "diagnosa_medis": "DM + HT" }` | `{ "predicted_diet_class": "DM + R. Garam", "rule_path": ["..."], "model_version": "..." }` |
| `POST /train` | `{ "dataset": "<nama berkas anonim>", "seed": 42 }` | Ringkasan model baru dan versinya |
| `POST /evaluate` | `{ "folds": 5, "seed": 42 }` | Akurasi, confusion matrix, metrik per kelas |
| `GET /model` | - | Versi, tanggal latih, ringkasan data |

## 9. Catatan Rencana
Format kolom unggahan pada `POST /api/v1/patients/import` untuk impor dari SIMPUS/RME berstatus *draft* (menunggu konfirmasi format ekspor Puskesmas Pragaan).
