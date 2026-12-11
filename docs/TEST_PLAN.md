# Test Plan & Validation Strategy
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. Test Objectives
Menguji fungsionalitas sistem secara menyeluruh melalui *Black-Box Testing* (7 modul), mengevaluasi performa klasifikasi model C4.5 (*Confusion Matrix*, *k-fold cross-validation* 5 & 10 fold), serta melakukan validasi klinis bersama Ahli Gizi melalui *blind test* pada 30–50 sampel baru, dengan waktu respons sistem <2 detik per pasien.

## 2. Testing Levels & Methods

### 2.1 Functional Testing (Black-Box Testing 7 Modul)
Pengujian fungsionalitas mencakup 7 modul utama sistem:
1. **Modul Autentikasi & RBAC:** Login dan hak akses peran (Admin, Ahli Gizi, Juru Masak).
2. **Modul Manajemen Pasien:** Pengelolaan data dasar pasien rawat inap.
3. **Modul Register Gizi (`rekam_medis_harian`):** Input data register gizi (kelompok umur, jenis kelamin, diagnosa).
4. **Modul Klasifikasi C4.5 (Lapis 1):** Inferensi kelas diet resmi (`TKTP`, `Lambung`, `R. Garam`, `R. Serat`, `DM` & kombinasinya).
5. **Modul Penapisan Konstrain Menu (Lapis 2):** Pencocokan siklus menu dapur dan eliminasi alergen.
6. **Modul Cetak Etiket Baki Saji (`etiket_saji`):** Pencetakan label etiket makanan untuk juru masak.
7. **Modul Evaluasi & Laporan:** Visualisasi metrik performa model dan rekap laporan.

Contoh kasus uji per modul (diperluas saat pelaksanaan):
| Modul | Kasus uji utama | Hasil diharapkan |
|---|---|---|
| 1 | Login benar, login salah, akses halaman peran lain, 6 percobaan cepat | Masuk ke dashboard peran; ditolak dengan pesan; 403; dibatasi laju |
| 2 | Tambah pasien, no_rm ganda, ubah data | Tersimpan; ditolak (unik); terbarui |
| 3 | Simpan register lengkap, diagnosa kosong, usia di batas 35 dan 55 | Tersimpan; ditolak; kelompok umur sesuai |
| 4 | DM + HT, Gastritis + HT, diagnosa tak dikenali, layanan ML mati | DM + R. Garam; Lambung + R. Garam; TKTP; galat jelas dan diet manual |
| 5 | Alergen kacang, tanpa menu cocok, kombinasi diet tanpa paket | Menu beralergen dieliminasi dengan alasan; peringatan; peringatan dan pilih manual |
| 6 | Cetak etiket ready, cetak ulang, cetak oleh peran lain | Berstatus printed; ditolak; 403 |
| 7 | Tampilkan CV 5 dan 10 fold, catat blind test | Metrik tersaji; tersimpan di berkas data evaluasi |

*(Catatan Pemetaan Modul: 7 modul black-box di atas sepadan dengan 6 area fitur di PRD — tempat Auth + Manajemen Pengguna & Pasien/Register dipecah — serta 8 modul kerja di `tasks.md` melalui tag `[Black-Box Modul 1..7]`.)*

### 2.2 Machine Learning Performance Evaluation
- **Metrics:** Akurasi, Presisi, *Recall*, *F1-Score* menggunakan *Confusion Matrix*, dilaporkan juga per kelas karena kelas tidak seimbang.
- **Validation:** *5-Fold* dan *10-Fold Cross-Validation* stratified dengan benih acak tetap (hasil latih awal CV 5-fold dan 10-fold sebesar 98,3%, bukan akurasi final).
- **Pembanding:** pohon entropy scikit-learn pada pembagian data yang sama; aturan hasil ekspor pohon dibandingkan dengan aturan referensi di LLD.
- **Validasi Algoritma:** tes unit entropi, information gain, dan gain ratio dengan contoh buku teks yang dihitung tangan.
- **Risiko Kebocoran Label:** label diet pada register ditentukan nutrisionis berdasarkan diagnosa; hasil dibahas terhadap kemungkinan skor tinggi mencerminkan aturan penentuan label, didukung metrik per kelas dan blind test pada data baru.
- **Reproduksibilitas:** setiap hasil dicatat bersama versi data dan versi kode.

### 2.3 Clinical Validation (Blind Test Ahli Gizi)
- **Metodologi:** Uji kesesuaian luaran sistem terhadap pertimbangan klinis langsung oleh Ahli Gizi Puskesmas Pragaan pada **30–50 sampel baru**. Ahli gizi menentukan diet sebelum melihat hasil sistem; kesesuaian dihitung per sampel dan per kelas.
- *(Catatan: Target akurasi final dan expert agreement bersifat usulan — belum diputuskan secara kaku).*

### 2.4 Performance Testing (<2 detik per pasien)
- Waktu diukur dari permintaan klasifikasi hingga hasil diterima, pada data uji sintetis, berulang (usulan 100 kali) dan dilaporkan median serta persentil tertinggi.
- Anggaran per tahap (usulan): prediksi ≤ 500 ms, Lapis 2 ≤ 500 ms, penyimpanan dan render ≤ 500 ms.
- Waktu respons cetak etiket <2 detik.

### 2.5 Security & Reliability Testing
- Otorisasi: setiap endpoint diuji untuk peran yang diizinkan dan yang tidak.
- Autentikasi: bcrypt salt rounds ≥ 12, pembatas percobaan login, perlindungan CSRF, atribut cookie sesi.
- Isolasi layanan ML: permintaan tanpa token ditolak; layanan tidak dapat diakses dari luar jaringan internal.
- Ketahanan: layanan ML dimatikan (diet manual tetap bisa), berkas siklus menu tidak valid (ditolak tanpa mengubah data aktif), pemulihan dari cadangan.
- Audit: login, perubahan diet, validasi, dan cetak tercatat tanpa data klinis mentah.

### 2.6 Usability Testing (Usulan)
Ahli Gizi dan Juru Masak menyelesaikan tugas utama (register sampai etiket; daftar baki sampai cetak) dengan data contoh; catat waktu, kesalahan, dan titik bingung. Cetak etiket contoh pada printer yang dipakai dan periksa keterbedaan diet, termasuk versi monokrom.

## 3. Test Environment & Tools
| Tujuan | Alat (rekomendasi) |
|---|---|
| Tes Laravel (unit, fitur, Livewire) | Pest |
| Tes layanan ML dan algoritma | pytest |
| Alur UI dan cetak | Playwright |
| Kualitas statis | Pint, Larastan/PHPStan, ruff, mypy |
| Basis data uji | MySQL 8 pada kontainer; data sintetis atau anonim |
| CI | GitHub Actions |

## 4. Entry & Exit Criteria (Usulan)
- **Masuk:** fitur selesai, lint dan tipe hijau, data uji siap.
- **Keluar:** seluruh tes otomatis hijau, 7 modul black-box lulus, waktu respons <2 detik terbukti, CV 5 dan 10 fold terdokumentasi dan dapat diulang, blind test selesai dan direkap.

## 5. Traceability
| Kebutuhan | Pengujian |
|---|---|
| FR-01 | Modul 1 |
| FR-02 | Modul 2 dan 3 |
| FR-03, NFR-01 | Modul 4, performa, evaluasi ML |
| FR-04 | Modul 5 |
| FR-05, FR-06 | Modul 5 dan 6 (validasi, siklus menu), audit |
| FR-07 | Modul 6 |
| FR-08 | Modul 7, evaluasi ML, blind test |
| NFR-02 sampai NFR-07 | Keamanan, keandalan, usabilitas, pencadangan |
