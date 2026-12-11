# Product Requirements Document (PRD)
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. Executive Summary
NutriCare adalah sistem informasi berbasis web dengan arsitektur dua lapis (*dual-stage*) yang dirancang untuk Puskesmas Pragaan, Sumenep. Sistem ini mengotomasi penentuan preskripsi diet medis menggunakan algoritma klasifikasi *Machine Learning* C4.5 berdasarkan data register gizi Puskesmas Pragaan (Oktober 2026, 405 baris total, dengan sampel latih usia 18–60 tahun sebanyak 182 baris), serta menyaring menu harian berdasarkan konstrain klinis dan mencetak etiket baki saji otomatis untuk juru masak dengan waktu respons sistem <2 detik per pasien.

## 2. Problem Statement
- **Keterbatasan SDM:** Puskesmas Pragaan hanya memiliki 1 nutrisionis dan 1 juru masak bangsal.
- **Proses Manual:** Pencatatan buku register gizi dan penulisan etiket nampan saji secara manual rentan terhadap keterlambatan dan *human error*.
- **Komorbiditas Kompleks:** Pasien dewasa dan lanjut usia dengan kondisi komorbiditas memerlukan aturan diet bertingkat dan pantangan bertumpuk yang sulit dihitung cepat tanpa komputasi.
- **Kesenjangan Integrasi:** Belum ada sistem di faskes tingkat pertama yang mengintegrasikan klasifikasi *machine learning* rekam medis dengan mesin penyeleksi menu bangsal rawat inap.

## 3. Product Vision & Goals
- **Vision:** Menjadi percontohan digitalisasi pelayanan gizi berbasis *machine learning* yang transparan (*interpretable AI*) dan aman di Puskesmas/Faskes Tingkat Pertama.
- **Goals:**
  1. Mengotomasi klasifikasi kelas diet medis dari data register gizi menggunakan C4.5 (fitur: kelompok umur, jenis kelamin, diagnosa).
  2. Menyediakan mesin penyeleksi menu berbasis konstrain dan ketersediaan siklus menu dapur.
  3. Mengurangi waktu operasional penentuan diet dan mencetak etiket baki saji secara akurat dengan waktu respons <2 detik per pasien.
  4. Menjaga prinsip kendali pakar (*human-in-the-loop*) bagi nutrisionis.

## 4. Target Users
1. **Ahli Gizi / Nutrisionis:** Memvalidasi hasil klasifikasi C4.5, memantau menu harian, dan verifikasi akhir sebelum distribusi.
2. **Juru Masak / Dapur Bangsal:** Menerima daftar rekap menu harian dan mencetak etiket baki nampan saji pasien.
3. **Admin:** Mengelola data pengguna dan konfigurasi sistem.
4. **SIMPUS / RME (Sistem Eksternal):** Menyediakan sumber data rekam medis pasien rawat inap.

## 5. Core Features & Scope
- **Module 1: Manajemen Pasien & Register Gizi (Input):** Pencatatan/impor data register gizi Puskesmas Pragaan (Oktober 2026, 405 baris, sampel latih usia 18–60 tahun sebanyak 182 baris). Fitur model yang benar-benar dilatih: kelompok umur (<35 / 35–55 / >55), jenis kelamin, dan diagnosa. Kelompok umur terisi otomatis dari usia pasien dan dapat dikoreksi; diagnosa dipilih dari daftar baku agar konsisten dengan aturan model.
- **Module 2: Lapis 1 - Klasifikasi Diet C4.5:** Pohon keputusan (*decision tree*) untuk menentukan kelas diet sah HANYA: TKTP, Lambung, R. Garam, R. Serat, DM, serta kombinasinya (mis. DM + R. Garam, DM + Lambung, Lambung + R. Garam). Hasil latih awal model: cross-validation 5-fold dan 10-fold sama-sama 98,3% (bukan akurasi final sistem). Hasil ditampilkan bersama jalur aturan (*rule path*) sebagai rekomendasi yang dapat disetujui atau diubah ahli gizi.
- **Module 3: Lapis 2 - Penapisan Menu Berbasis Konstrain:** Perhitungan kebutuhan energi harian menggunakan formula *Harris-Benedict* ($TEE = BMR \times AF \times SF$, `SF` opsional default `1.0`), pencocokan jadwal siklus menu dapur **10 hari**, dan eliminasi alergen. Berat badan, tinggi badan, faktor aktivitas, faktor stres, dan alergen pasien dimasukkan sebagai parameter sementara saat proses dijalankan dan tidak disimpan ke 5 tabel utama. Setiap menu yang dieliminasi ditampilkan dengan alasannya. (Catatan: Yang merupakan rencana pengembangan tahap berikutnya adalah pemanfaatan fitur klinis detail GDS/TD/BB/TB/IMT/asam urat sebagai input model C4.5, sedangkan data register saat ini menggunakan kelompok umur, jenis kelamin, dan diagnosa).
- **Module 4: Manajemen Menu & Dapur:** Pengelolaan siklus menu 10 hari beserta komposisi bahan makanan. Data siklus menu disimpan sebagai berkas data terkelola (bukan tabel), dapat dilihat di aplikasi dan diperbarui lewat unggah berkas yang divalidasi.
- **Module 5: Cetak Etiket Baki Saji:** Otomasi pencetakan label etiket makanan (`etiket_saji`) untuk nampan pasien rawat inap, dengan pita warna per kelas diet, versi cetak monokrom, serta peringatan alergen dicetak tebal bila ada.
- **Module 6: Evaluasi & Laporan:** Evaluasi performa model (black-box 7 modul, confusion matrix, k-fold cross-validation 5 & 10 fold, serta blind test ahli gizi pada 30–50 sampel baru). Hasil evaluasi dan blind test disimpan sebagai berkas data evaluasi. *(Catatan: Untuk pengujian black-box 7 modul di TEST_PLAN, cakupan 6 area fitur di atas dipetakan ke 7 modul uji fungsional: Auth, Pasien, Register Gizi, Klasifikasi C4.5, Penapisan Lapis 2 & Validasi, Cetak Etiket, serta Evaluasi & Laporan).*

## 6. Success Metrics & Performance Targets
- **Waktu Respons Sistem:** <2 detik per pasien, diukur nyata pada setiap klasifikasi dan ditampilkan di antarmuka.
- **Evaluasi Model Awal:** Cross-validation 5-fold dan 10-fold awal sebesar 98,3% (hasil latih awal).
- **Metode Pengujian:** Black-box testing pada 7 modul, k-fold cross-validation (5 & 10), serta blind test ahli gizi pada 30–50 sampel baru.
- *(Catatan: Target akurasi final, expert agreement, dan efisiensi waktu operasional bersifat usulan — belum diputuskan secara kaku).*

## 7. Asumsi, Batasan, dan Di Luar Cakupan
**Asumsi**
- Label diet pada register ditentukan oleh nutrisionis; karena itu hasil evaluasi dilaporkan juga per kelas (precision, recall, F1) dan dibahas terhadap risiko kebocoran label, bukan hanya sebagai satu angka.
- Satu Puskesmas, satu nutrisionis, dan satu juru masak menjadi skala operasional; beban pengguna serentak kecil.
- Server lokal Puskesmas dapat menjalankan kontainer; bila tidak, tersedia alternatif penyajian model tanpa layanan Python terpisah (lihat TRD).

**Batasan**
- Skema basis data dikunci pada 5 tabel ERD Bab 3.
- Hasil C4.5 bersifat rekomendasi; keputusan akhir ada pada ahli gizi.
- Mekanisme impor otomatis dari SIMPUS/RME belum diputuskan; impor awal dilakukan sebagai unggah berkas.

**Di luar cakupan tahap ini**
- Fitur klinis detail (GDS, TD, BB/TB/IMT, asam urat) sebagai input model C4.5.
- Integrasi SIMPUS/RME secara langsung dan sinkron.
- Aplikasi seluler asli.

## 8. Keputusan Teknologi (Ringkasan)
Web dan backend memakai **Laravel**, basis data **MySQL 8**, dan satu layanan Python internal untuk algoritma C4.5. Rincian ada di TRD dan SYSTEM_DESIGN.

## 9. Prinsip Pengalaman Pengguna (Ringkasan)
Satu layar kerja per pasien (Register, Diet, Menu, Validasi) dengan pratinjau etiket langsung; jalur aturan dan alasan eliminasi selalu terlihat; antarmuka juru masak sangat sederhana; warna kelas diet tidak pernah menjadi satu-satunya penanda. Rincian ada di WIREFRAME dan dokumen perancangan antarmuka.
