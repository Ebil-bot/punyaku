# High-Level Design (HLD)
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. Architectural Components
Pola: **monolit modular Laravel** ditambah **satu layanan algoritma Python internal**. Teknologi: Laravel dan MySQL 8 diputuskan; komponen lain berstatus rekomendasi (lihat TRD).

```
+--------------------------------------------------------+
|  Browser (Ahli Gizi, Juru Masak, Admin)                |
+---------------------------+----------------------------+
                            | HTTPS (UI & REST /api/v1)
+---------------------------v----------------------------+
|  Laravel (Application Server)                          |
|  Auth & RBAC | Livewire UI | REST API                  |
|  Action: Register > Klasifikasi > Penapisan >          |
|          Validasi > Etiket                             |
|  Lapis 2: Harris-Benedict, siklus 10 hari, alergen     |
+-------------+--------------------------+---------------+
              | HTTP internal            | Eloquent / SQL
              | (token bersama)          |
+-------------v------------+   +---------v---------------+
|  Layanan ML (Python)     |   |  MySQL 8 (5 tabel ERD)  |
|  C4.5: latih, prediksi,  |   |  pengguna, pasien,      |
|  evaluasi CV 5 & 10 fold |   |  rekam_medis_harian,    |
|  model berversi (JSON)   |   |  resep_menu, etiket_saji|
+--------------------------+   +-------------------------+
              Berkas data: siklus menu, log audit, data evaluasi
```

| Komponen | Tanggung jawab |
|---|---|
| Auth & RBAC | Login, sesi, token API, pembatasan hak akses per peran |
| UI (Livewire) | Antrean pasien, lembar pasien bertahap, tiket baki, evaluasi |
| Actions | Satu alur per kasus penggunaan (register, klasifikasi, setujui, buat etiket) |
| Mesin Konstrain (Lapis 2) | Harris-Benedict, pencocokan siklus menu 10 hari, eliminasi alergen beserta alasan |
| Klien Layanan ML | Memanggil prediksi, batas waktu, penanganan galat |
| Layanan ML | Preprocessing, C4.5 (gain ratio), prediksi dengan rule path, evaluasi CV |
| MySQL | Penyimpanan 5 tabel relasional |
| Berkas data | Siklus menu, log audit, model, data evaluasi |

## 2. Component Interactions & Data Flow (<2 detik per pasien)
1. **Authentication Flow:** Pengguna mengirim kredensial ke halaman login (web) atau `/api/v1/auth/login` (API). Server memvalidasi hash password (bcrypt) dan membuat sesi cookie (web) atau token Bearer (API). Percobaan login dibatasi dan dicatat di log audit.
2. **Register Gizi Input Flow:** Ahli Gizi / Admin menginput data register gizi ke `/api/v1/patients/{id}/records` (`rekam_medis_harian`). Kelompok umur terisi otomatis dari usia.
3. **Classification & Filtering Flow (Dual-Stage):**
   - Klien memanggil `/api/v1/prescriptions/generate/{record_id}` dengan parameter sementara opsional (BB, TB, faktor aktivitas, alergen).
   - Laravel mengirim fitur (kelompok umur, jenis kelamin, diagnosa ternormalisasi) ke layanan ML, yang mengembalikan kelas diet resmi (`TKTP`, `Lambung`, `R. Garam`, `R. Serat`, `DM` & kombinasinya) beserta rule path (*Stage 1*). Hasil disimpan ke `rekam_medis_harian.hasil_klasifikasi_diet`.
   - Laravel menghitung kebutuhan energi (Harris-Benedict), mencocokkan siklus menu 10 hari dengan kelas diet, dan menepis menu beralergen dengan alasan (*Stage 2*).
   - Hasil dikembalikan beserta waktu proses untuk divalidasi Ahli Gizi.
4. **Expert Validation Flow:** Ahli Gizi menyetujui atau mengubah diet/menu (perubahan disertai catatan dan dicatat di log audit), lalu sistem menyimpan `resep_menu` (status `approved`) dan `etiket_saji` (status `ready`).
5. **Etiquette Printing Flow:** Juru Masak membuka daftar baki, mengakses `/api/v1/etiquette/{patient_id}` atau halaman cetak, mencetak label, dan status berubah menjadi `printed`.
6. **Evaluation Flow:** Ahli Gizi/Admin menjalankan evaluasi (CV 5 & 10 fold) lewat layanan ML; hasil, confusion matrix, dan data blind test disimpan sebagai berkas data evaluasi dan ditampilkan di laporan.

## 3. Failure Handling
| Kondisi | Perilaku |
|---|---|
| Layanan ML tidak menjawab dalam batas waktu | Galat jelas ditampilkan; Ahli Gizi dapat memilih diet manual dari daftar diet sah |
| Tidak ada menu siklus yang cocok setelah penapisan | Pesan jelas dan opsi pilih menu manual |
| Berkas siklus menu tidak valid saat diunggah | Ditolak dengan rincian kesalahan; data aktif tidak berubah |
| Gagal menyimpan | Data pada layar dipertahankan dan pesan perbaikan ditampilkan |

## 4. Deployment View
Docker Compose menjalankan `nginx`, `app` (php-fpm Laravel), `mysql`, dan `ml-service`. Hanya `nginx` yang terbuka ke jaringan Puskesmas; `ml-service` dan `mysql` hanya di jaringan internal kontainer.
