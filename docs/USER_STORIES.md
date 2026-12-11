# User Stories & Acceptance Criteria
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. Epic 1: Autentikasi dan Manajemen Pengguna
### US-101: Login Sistem Berbasis Peran
- **As a** Ahli Gizi / Juru Masak / Administrator,
- **I want to** login ke dalam sistem menggunakan kredensial yang aman,
- **So that** saya dapat mengakses fitur sesuai dengan hak akses peran masing-masing.
- **Acceptance Criteria:**
  1. Halaman login menampilkan input username dan password serta pilihan peran. *(Catatan: peran juga dapat ditentukan otomatis dari akun; perilaku akhir menunggu keputusan.)*
  2. Sistem menolak login jika kredensial salah dan menampilkan pesan peringatan yang tidak membocorkan mana yang salah; percobaan berulang dibatasi lajunya.
  3. Setelah login berhasil, pengguna diarahkan ke dashboard yang sesuai dengan perannya.

### US-102: Kelola Akun Pengguna
- **As a** Administrator,
- **I want to** menambah, mengubah peran, dan menonaktifkan akun pengguna,
- **So that** hanya petugas yang berwenang yang dapat memakai sistem.
- **Acceptance Criteria:**
  1. Admin dapat menambah akun dengan peran admin, ahli_gizi, atau juru_masak.
  2. Kata sandi tidak pernah ditampilkan kembali dan disimpan sebagai hash bcrypt.
  3. Perubahan akun tercatat di log audit.

## 2. Epic 2: Manajemen Data Register Gizi & Pasien
### US-201: Input dan Impor Data Register Gizi Pasien
- **As a** Ahli Gizi / Admin,
- **I want to** menginput dan mengelola data register gizi pasien rawat inap (berdasarkan data Puskesmas Pragaan Oktober 2026, 405 baris; sampel latih usia 18–60 tahun sebanyak 182 baris),
- **So that** data register pasien (kelompok umur, jenis kelamin, diagnosa) siap diproses oleh mesin klasifikasi diet.
- **Acceptance Criteria:**
  1. Tersedia form input data register gizi pasien lengkap; kelompok umur terisi otomatis dari usia dan dapat dikoreksi; diagnosa dipilih dari daftar baku.
  2. Data tersimpan dalam tabel `pasien` dan `rekam_medis_harian` sesuai skema database ERD Bab 3.
  3. Isian wajib yang kosong ditolak dengan pesan perbaikan yang jelas.

## 3. Epic 3: Lapis 1 - Klasifikasi Diet C4.5
### US-301: Klasifikasi Otomatis Kelas Diet Sah
- **As a** Ahli Gizi,
- **I want to** menjalankan proses klasifikasi otomatis menggunakan model C4.5 berdasarkan fitur kelompok umur, jenis kelamin, dan diagnosa,
- **So that** sistem merekomendasikan kelas diet resmi yang sah (TKTP, Lambung, R. Garam, R. Serat, DM, serta kombinasinya seperti `DM + R. Garam`, `DM + Lambung`, `Lambung + R. Garam`).
- **Acceptance Criteria:**
  1. Sistem menjalankan algoritma C4.5 dengan hasil latih awal cross-validation 5-fold dan 10-fold sebesar 98,3%.
  2. Hasil klasifikasi menampilkan kelas diet resmi beserta jalur aturan logika (*rule path*) dan waktu proses.
  3. Ahli gizi dapat menyetujui atau menyesuaikan hasil rekomendasi tersebut (*human-in-the-loop*) dalam waktu respons <2 detik per pasien.

### US-302: Ubah Diet Manual dengan Catatan
- **As a** Ahli Gizi,
- **I want to** mengubah diet rekomendasi sistem (atau memilih diet manual bila layanan klasifikasi tidak tersedia) dengan menyertakan catatan,
- **So that** keputusan klinis tetap pada saya dan perubahannya dapat ditelusuri.
- **Acceptance Criteria:**
  1. Pilihan diet hanya dari daftar kelas diet sah.
  2. Catatan alasan wajib diisi bila diet final berbeda dari hasil model; perubahan tercatat di log audit.
  3. Bila layanan klasifikasi gagal, sistem menampilkan galat yang jelas dan menawarkan pilihan diet manual tanpa kehilangan data pada layar.

## 4. Epic 4: Lapis 2 - Penapisan Menu & Konstrain Dapur
### US-401: Penapisan Menu Berbasis Konstrain Siklus Dapur & Alergi
- **As a** Ahli Gizi,
- **I want to** menyaring menu harian berdasarkan kecocokan siklus menu dapur dan eliminasi bahan alergen pasien,
- **So that** menu yang direkomendasikan aman dan sesuai dengan kondisi pasien.
- **Acceptance Criteria:**
  1. Sistem mencocokkan rekomendasi diet dengan jadwal siklus menu dapur 10 hari.
  2. Sistem memfilter dan mengeliminasi menu yang mengandung alergen pasien, dan menampilkan alasan setiap eliminasi.
  3. Daftar rekomendasi menu harian ditampilkan untuk divalidasi oleh ahli gizi sebelum disimpan ke tabel `resep_menu`.

### US-402: Input Parameter Sementara Kebutuhan Energi
- **As a** Ahli Gizi,
- **I want to** memasukkan berat badan, tinggi badan, faktor aktivitas, dan alergen pasien saat memproses menu,
- **So that** sistem menghitung kebutuhan energi (Harris-Benedict) dan memfilter menu yang sesuai.
- **Acceptance Criteria:**
  1. Parameter dipakai hanya untuk proses dan tidak disimpan ke 5 tabel.
  2. Kebutuhan energi (BMR dan TEE) ditampilkan bersama rekomendasi menu.
  3. Bila tidak ada menu yang cocok, sistem menampilkan pesan yang jelas dan opsi pilih menu manual.

### US-403: Kelola Siklus Menu 10 Hari
- **As a** Administrator / Ahli Gizi,
- **I want to** melihat dan memperbarui siklus menu 10 hari beserta bahan makanan,
- **So that** rekomendasi selalu sesuai dengan menu yang benar-benar disiapkan dapur.
- **Acceptance Criteria:**
  1. Siklus menu aktif dapat dilihat per hari beserta komponen dan bahan.
  2. Pembaruan dilakukan lewat unggah berkas yang divalidasi strukturnya; berkas tidak valid ditolak dengan rincian dan data aktif tidak berubah.
  3. Perubahan siklus menu tercatat di log audit.

## 5. Epic 5: Manajemen Dapur & Cetak Etiket Baki Saji
### US-501: Cetak Label Etiket Baki Saji (`etiket_saji`)
- **As a** Juru Masak / Dapur Bangsal,
- **I want to** mencetak label etiket baki makanan untuk setiap pasien rawat inap berdasarkan tabel `etiket_saji`,
- **So that** nampan saji makanan teridentifikasi dengan akurat tanpa risiko tertukar saat distribusi ke bangsal.
- **Acceptance Criteria:**
  1. Tersedia tombol cetak etiket pada menu pasien yang telah divalidasi ahli gizi.
  2. Etiket memuat informasi: Nama Pasien, Nomor Rekam Medis, Nomor Kamar/Bangsal, Jenis Diet, dan Daftar Menu Makanan.
  3. Waktu respons cetak etiket <2 detik.
  4. Jenis diet terlihat jelas pada etiket, dengan penanda warna dan teks, serta tetap terbedakan pada cetak hitam-putih.

### US-502: Daftar Baki Hari Ini dan Status Cetak
- **As a** Juru Masak,
- **I want to** melihat daftar baki yang siap dicetak per kamar dan statusnya,
- **So that** saya tidak melewatkan atau mencetak ganda etiket.
- **Acceptance Criteria:**
  1. Hanya etiket berstatus `ready` yang dapat dicetak; setelah dicetak statusnya menjadi `printed`.
  2. Tersedia aksi cetak per baki dan cetak semua.
  3. Antarmuka tidak menampilkan istilah klasifikasi atau machine learning.

## 6. Epic 6: Evaluasi Model Machine Learning
### US-601: Evaluasi Kinerja Model C4.5 & Validasi Pakar
- **As a** Administrator / Ahli Gizi,
- **I want to** melihat metrik evaluasi kinerja model (black-box 7 modul, confusion matrix, k-fold cross-validation 5 & 10 fold, serta blind test ahli gizi pada 30–50 sampel baru),
- **So that** keandalan dan performa sistem teruji secara komprehensif.
- **Acceptance Criteria:**
  1. Sistem menampilkan hasil pengujian black-box 7 modul dan confusion matrix model C4.5, termasuk metrik per kelas.
  2. Hasil k-fold cross-validation 5 & 10 fold serta rekap blind test ahli gizi (30–50 sampel baru) tersaji dalam laporan evaluasi.
  3. Angka 98,3% selalu diberi keterangan sebagai hasil latih awal, bukan akurasi final.

## 7. Epic 7: Keamanan dan Keandalan
### US-701: Jejak Aktivitas (Audit Trail)
- **As a** Administrator,
- **I want to** aktivitas penting (login, perubahan diet, validasi, cetak, perubahan siklus menu) tercatat,
- **So that** tindakan dapat ditelusuri bila diperlukan.
- **Acceptance Criteria:**
  1. Log berkas mencatat aksi, waktu, pelaku, dan ID terkait.
  2. Log tidak memuat data klinis mentah.
  3. Log dirotasi harian dan ikut dicadangkan.

## 8. Definition of Done (Usulan)
Tes otomatis hijau, lint dan analisis tipe hijau, kriteria penerimaan terpenuhi dan terbukti, waktu respons <2 detik pada alur terkait, serta dokumen terkait diperbarui.
