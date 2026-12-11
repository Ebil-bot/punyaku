# Software Requirements Specification (SRS)
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. Introduction
### 1.1 Purpose
Dokumen ini merinci spesifikasi perangkat lunak untuk sistem **NutriCare**, mencakup kebutuhan fungsional, non-fungsional, antarmuka, dan batasan operasional berdasarkan laporan skripsi dan data register gizi Puskesmas Pragaan (Oktober 2026, 405 baris total, sampel latih usia 18–60 tahun sebanyak 182 baris).

### 1.2 Scope
Sistem dikembangkan berbasis web, mencakup modul autentikasi, manajemen data register gizi pasien, mesin klasifikasi C4.5 (fitur: kelompok umur, jenis kelamin, diagnosa), mesin penyeleksi menu konstrain (pencocokan siklus menu dapur dan eliminasi alergen), manajemen siklus dapur, pencetakan etiket (`etiket_saji`), dan evaluasi kinerja model.

### 1.3 Definitions
- **Lapis 1:** klasifikasi kelas diet dengan C4.5. **Lapis 2:** penapisan menu berbasis konstrain.
- **Rule path:** jalur aturan pohon keputusan yang mengarah ke satu hasil klasifikasi.
- **Parameter sementara:** data input (BB, TB, faktor aktivitas, alergen) yang dipakai saat proses dan tidak disimpan ke 5 tabel.
- **Berkas data:** penyimpanan non-relasional berbasis berkas untuk siklus menu, log audit, model, dan data evaluasi.

## 2. Overall Description
### 2.1 Product Perspective
NutriCare beroperasi di lingkungan Puskesmas Pragaan sebagai aplikasi web yang diakses oleh Ahli Gizi / Nutrisionis dan Juru Masak, serta terhubung dengan data register gizi dan SIMPUS/RME.

### 2.2 Operating Environment
- **Backend (Diputuskan):** Laravel (PHP), versi stabil terbaru yang dipin saat inisialisasi.
- **Basis Data (Diputuskan):** MySQL 8 untuk penyimpanan 5 tabel ERD Bab 3 (`pengguna`, `pasien`, `rekam_medis_harian`, `resep_menu`, `etiket_saji`).
- **Frontend (Rekomendasi):** Blade, Livewire, Alpine, dan Tailwind CSS.
- **Layanan Algoritma (Rekomendasi):** Layanan Python internal (FastAPI) untuk C4.5; pustaka Pandas/NumPy, dengan scikit-learn sebagai pembanding penelitian.
- **Deployment (Rekomendasi):** Docker / Docker Compose.
- **Browser:** Google Chrome, Mozilla Firefox, Microsoft Edge versi terbaru.

### 2.3 User Classes
| Peran | Akses utama |
|---|---|
| Ahli Gizi | Register, klasifikasi, penapisan menu, validasi, siklus menu, evaluasi |
| Juru Masak | Daftar baki dan cetak etiket |
| Admin | Pengguna, siklus menu, evaluasi, konfigurasi |

### 2.4 Constraints dan Asumsi
- Skema basis data dikunci pada 5 tabel ERD Bab 3.
- Hasil C4.5 adalah rekomendasi; keputusan akhir pada Ahli Gizi.
- Impor otomatis dari SIMPUS/RME belum diputuskan; tahap awal berupa unggah berkas.
- Label diet pada register ditentukan nutrisionis; evaluasi model mempertimbangkan risiko kebocoran label.

## 3. Specific Requirements
### 3.1 Functional Requirements
- **FR-01: Autentikasi Pengguna:** Sistem harus menyediakan login berbasis peran (*Role-Based Access Control* - RBAC) untuk Administrator, Ahli Gizi (Nutrisionis), dan Juru Masak. Sesi web memakai cookie aman; akses API memakai token Bearer. Percobaan login dibatasi lajunya.
- **FR-02: Manajemen Data Register Gizi Pasien:** Pengguna dapat menginput/memperbarui data register gizi pasien rawat inap (berdasarkan data Puskesmas Pragaan Oktober 2026, 405 baris; sampel latih usia 18–60 tahun sebanyak 182 baris). Fitur model yang dilatih: kelompok umur (<35 / 35–55 / >55), jenis kelamin, dan diagnosa. Kelompok umur terisi otomatis dari usia; diagnosa dipilih dari daftar baku.
- **FR-03: Klasifikasi Diet C4.5 (Lapis 1):** Sistem harus memproses data register pasien melalui model pohon keputusan C4.5 untuk menghasilkan rekomendasi kelas diet sah HANYA: TKTP, Lambung, R. Garam, R. Serat, DM, serta kombinasinya (mis. DM + R. Garam, DM + Lambung, Lambung + R. Garam). Hasil latih awal cross-validation 5-fold dan 10-fold sama-sama 98,3%. Hasil menyertakan rule path dan waktu proses. Bila layanan algoritma tidak tersedia, sistem menampilkan galat yang jelas dan memungkinkan Ahli Gizi memilih diet secara manual dari daftar diet sah.
- **FR-04: Penapisan Menu Berbasis Konstrain (Lapis 2):** Sistem menghitung Basal Metabolic Rate (BMR) dan Total Energy Expenditure ($TEE = BMR \times AF \times SF$, `SF` opsional default `1.0`) berdasarkan formula *Harris-Benedict* (Bab 2.2.3 skripsi), mencocokkan dengan siklus menu dapur **10 hari**, dan memfilter bahan makanan yang mengandung alergen pasien. Berat badan, tinggi badan, faktor aktivitas, faktor stres, dan alergen diterima sebagai parameter sementara yang tidak disimpan ke 5 tabel. Setiap menu yang dieliminasi disertai alasan. (Catatan: Pemanfaatan fitur klinis detail GDS/TD/BB/TB/IMT/asam urat sebagai input model C4.5 adalah rencana pengembangan lanjutan).
- **FR-05: Validasi Pakar (*Human-in-the-loop*):** Ahli Gizi dapat meninjau, menyetujui, atau memodifikasi hasil rekomendasi diet dan menu sebelum difinalisasi. Perubahan diet dari hasil model wajib disertai catatan singkat dan tercatat di log audit.
- **FR-06: Manajemen Siklus Menu Dapur:** Administrator / Ahli Gizi dapat melihat jadwal siklus menu 10 hari beserta komposisi bahan makanan, dan memperbaruinya melalui unggah berkas data yang divalidasi strukturnya sebelum menggantikan data aktif. Perubahan dicatat di log audit.
- **FR-07: Pencetakan Etiket Baki Saji:** Juru masak dapat mencetak label etiket baki saji (`etiket_saji`) makanan berisi identitas pasien, nomor rekam medis, nomor kamar, jenis diet, daftar menu yang disetujui, serta peringatan alergen **dicetak tebal** bila ada alergen pada sesi proses. Hanya etiket berstatus `ready` yang dapat dicetak; setelah dicetak status menjadi `printed`.
- **FR-08: Evaluasi Kinerja Model:** Sistem menyediakan modul pengujian model C4.5 meliputi *black-box testing* 7 modul, *confusion matrix* dengan metrik per kelas, *k-fold cross-validation* (5 & 10 fold), serta *blind test* ahli gizi pada 30–50 sampel baru. Hasil disimpan sebagai berkas data evaluasi.

### 3.2 Non-Functional Requirements
- **NFR-01: Kinerja (Performance):** Waktu respons sistem untuk eksekusi klasifikasi dan penapisan menu harus selesai dalam waktu <2 detik per pasien, diukur pada setiap permintaan.
- **NFR-02: Keamanan (Security):** Autentikasi sandi terenkripsi (bcrypt, salt rounds ≥ 12), pembatasan hak akses berbasis peran di sisi server, perlindungan CSRF, serta pencatatan log aktivitas (*audit trail*) berbasis berkas yang tidak memuat data klinis mentah.
- **NFR-03: Kegunaan (Usability):** Antarmuka intuitif, responsif, dan mudah dioperasikan oleh pengguna; status tidak hanya dibedakan lewat warna.
- **NFR-04: Keandalan (Reliability):** Sistem memiliki mekanisme penanganan galat (*error handling*) satu bentuk, pencatatan audit, dan jalur diet manual bila layanan algoritma gagal.
- **NFR-05: Pencadangan:** Cadangan basis data dan berkas data dilakukan harian dan dapat dipulihkan.
- **NFR-06: Kemudahan Pemeliharaan:** Kode mengikuti standar kualitas (format otomatis, analisis statis, tes otomatis) dan modul algoritma terpisah dari kode web.
- **NFR-07: Privasi Data:** Data pasien asli tidak disimpan di repositori; data uji bersifat anonim atau sintetis.

### 3.3 External Interface Requirements
- **Antarmuka Pengguna:** Web responsif; layar per peran sesuai WIREFRAME.
- **Antarmuka Perangkat Lunak:** REST API `/api/v1` (lihat API_SPEC); layanan algoritma internal tidak dibuka ke jaringan luar.
- **Antarmuka Perangkat Keras:** Printer etiket/kertas kecil; jenis dan ukuran kertas menunggu konfirmasi Puskesmas.
- **Antarmuka Komunikasi:** HTTPS untuk akses pengguna; HTTP internal antar kontainer dengan token bersama.

### 3.4 Data Requirements
- 5 tabel relasional sesuai ERD Bab 3.
- Berkas data: siklus menu 10 hari, log audit, model C4.5 berversi, dan data evaluasi (termasuk blind test).
- Parameter sementara (BB, TB, faktor aktivitas, alergen) tidak dipersistenkan.
