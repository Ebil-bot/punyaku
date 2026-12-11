# Wireframe & UI/UX Layout Specification
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. Layout Structure
NutriCare menggunakan desain antarmuka responsif berbasis web (Blade + Livewire + Tailwind CSS) dengan tampilan berbeda per peran.

**Ahli Gizi / Admin** (tiga bagian):
1. **Sidebar Navigation:** Logo NutriCare, Antrean Pasien, Lembar Pasien, Siklus Menu, Daftar Baki, Evaluasi dan Laporan (Admin: Kelola Pengguna).
2. **Top Header:** Judul halaman, status Puskesmas Pragaan, profil pengguna, dan tombol Logout.
3. **Main Content Area:** Antrean, lembar kerja bertahap, tabel, dan pratinjau etiket (`etiket_saji`).

**Juru Masak:** tanpa sidebar; langsung ke Daftar Baki hari ini dengan satu tombol keluar.

## 2. Token Desain (Ringkasan)
| Elemen | Nilai |
|---|---|
| Latar / Teks / Aksi utama | Porselen `#F2F4F3` / Tinta Biru `#1F2D3D` / Hijau Daun Tua `#2F5D50` |
| Pembatas / Peringatan | Garis Kertas `#CBD3D0` / Merah Bata `#B3402F` (hanya alergen dan peringatan) |
| Warna diet | DM `#2F6FB5`, R. Garam `#D9822B`, Lambung `#E0B72E`, R. Serat `#4C9A5B`, TKTP `#7A5BB0`; kombinasi = pita terbelah dua |
| Huruf | Atkinson Hyperlegible (UI), Barlow Condensed (nama diet, nomor kamar, etiket) |
| Aturan | Warna diet selalu disertai teks; versi cetak monokrom memakai pola per diet; target sentuh juru masak ≥ 48 px |

## 3. Screen Wireframes (ASCII Representation — Contoh/Dummy Data)

### 3.0 Halaman Login
```
┌────────────────────────────────────────────────┐
│                   NutriCare                    │
│         Puskesmas Pragaan — Rawat Inap         │
│                                                │
│  Username   [                              ]   │
│  Password   [                              ]   │
│  Peran      [ Otomatis / Pilihan*       ▾ ]   │
│                                                │
│                 [   Masuk   ]                  │
└────────────────────────────────────────────────┘
*Mode pilihan peran vs deteksi otomatis akun berstatus draft (US-101).
```

### 3.1 Antrean Pasien (Beranda Ahli Gizi)
Hanya satu baris ringkasan, tanpa kartu statistik. Angka evaluasi (mis. CV awal 98,3%) berada di halaman Evaluasi, bukan di beranda harian.
```
┌────────────────────────────────────────────────────────────────────────┐
│ [NutriCare]   Antrean | Lembar Pasien | Siklus Menu | Baki | Evaluasi │ [User: Ahli Gizi ▾] │
├────────────────────────────────────────────────────────────────────────┤
│ 5 menunggu validasi · 12 etiket siap cetak  [+ Pasien] [Impor CSV]   │
│                                                                        │
│ Kamar        Pasien         No RM        Diagnosa      Status      Aksi│
│ ────────────────────────────────────────────────────────────────────── │
│ Melati 3A    Siti Aminah    RM-2026-001  DM + HT       ◐ Menunggu [Proses]│
│ Anggrek 1    Budi Santoso   RM-2026-002  Gastritis     ○ Belum    [Proses]│
│ Mawar 2B     (contoh)       RM-2026-003  GEA           ✓ Disetujui [Lihat]│
│                                                                        │
│ Status: ○ Belum diklasifikasi  ◐ Menunggu validasi  ✓ Disetujui  ▣ Tercetak│
└────────────────────────────────────────────────────────────────────────┘
```
Keadaan kosong: "Belum ada pasien hari ini. Tambah pasien dari register."

### 3.1a Modal Tambah / Ubah Pasien & Impor Register
```
┌───────────────────────────────────────────┐
│ Tambah / Ubah Pasien                  [✕] │
│ No. RM        [ RM-2026-001             ] │
│ Nama Lengkap  [ Siti Aminah             ] │
│ Usia (tahun)  [ 45 ]  Jenis Kelamin [P▾]  │
│ Kamar/Bangsal [ Melati 3A               ] │
│                        [ Batal ] [Simpan] │
└───────────────────────────────────────────┘
```
Modal **Impor CSV** menerima berkas register gizi (SIMPUS/RME) dan menampilkan ringkasan baris valid/gagal sebelum disimpan.

### 3.2 Lembar Pasien (Register, Diet C4.5, Menu Lapis 2, Validasi)
```
┌─────────────┬────────────────────────────────────┬─────────────────────┐
│ Antrean     │ Siti Aminah · RM-2026-001 · Melati 3A│ Etiket (langsung)   │
│ Melati 3A   │                                      │ ┌─────────────────┐ │
│  Siti A. ◐  │ 1 Register                           │ │ ▓▓▓▓ │ ░░░░░░░░ │ │
│ Anggrek 1   │   Tanggal        [ 2026-10-06 ]      │ │ DM + R. GARAM   │ │
│  Budi S. ○  │   Kelompok umur  [ 35–55 ▾ ] otomatis│ │ Siti Aminah     │ │
│             │   Jenis kelamin  [ P ▾ ]             │ │ RM-2026-001     │ │
│             │   Diagnosa       [ DM ✕ ] [ HT ✕ ] + │ │ Melati 3A       │ │
│             │                                      │ │ - Tim DM+R.Garam│ │
│             │ 2 Diet (C4.5)      [Tentukan diet]   │ │ - Sayur Sop     │ │
│             │   DM + R. GARAM  (rekomendasi sistem)│ │ - Buah Pepaya   │ │
│             │   Diagnosa memuat DM dan HT, maka    │ │ **ALERGI: KACANG│ │
│             │   DM + R. Garam       Selesai 0,8 dtk│ │  (contoh dummy) │ │
│             │   [Setujui diet]  [Ubah diet]        │ └─────────────────┘ │
│             │                                      │                     │
│             │ 3 Menu (Lapis 2)                     │ [Simpan & buat      │
│             │   BB [62] kg  TB [155] cm  AF [1,2▾] │  etiket]            │
│             │   SF [1,0▾]   Alergen [kacang ✕] [+] │                     │
│             │   Kebutuhan energi: 1650 kkal        │                     │
│             │   ✓ Tim DM + R. Garam (siklus hari 4)│                     │
│             │   ✕ Bubur kacang hijau: mengandung   │                     │
│             │     kacang (alergen pasien)          │                     │
│             │                                      │                     │
│             │ 4 Validasi   Ringkasan lalu simpan   │                     │
└─────────────┴────────────────────────────────────┴─────────────────────┘
```
Catatan: BB, TB, aktivitas (AF), stres (SF), dan alergen adalah parameter sementara (tidak disimpan ke 5 tabel). "Ubah diet" membuka pilihan dari daftar diet sah dan mewajibkan catatan; hasil ubahan ditandai "diubah ahli gizi". Bila layanan klasifikasi gagal: galat jelas dan pilihan diet manual.

### 3.3 Daftar Baki Hari Ini (Juru Masak)
```
┌────────────────────────────────────────────────────────────────────────┐
│ Baki hari ini                                   [ Cetak semua ] [Keluar]│
├────────────────────────────────────────────────────────────────────────┤
│ Melati 3A                                                              │
│ ◤▓▓│ DM + R. GARAM        Siti Aminah       RM-2026-001                 │
│    │ Tim DM + R. Garam, Sayur Sop, Buah Pepaya (contoh dummy) [ Cetak ] │
│                                                                        │
│ Anggrek 1                                                              │
│ ◤░░│ LAMBUNG              Budi Santoso      RM-2026-002                 │
│    │ Bubur Lunak, Sup Bening (contoh dummy)                  [ Cetak ] │
│                                                                        │
│ Mawar 2B   ▣ Tercetak (memudar)                                        │
└────────────────────────────────────────────────────────────────────────┘
```
Tiket berbentuk tag bersudut terpotong dengan pita diet di sisi kiri. Hanya etiket `ready` yang muncul sebagai dapat dicetak.

### 3.4 Etiket Cetak
```
┌────────────────────────────────────────────┐
│ ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓ │ ░░░░░░░░░░░░░░░░░░░░░░ │  pita diet (warna / pola monokrom)
│ DM + R. GARAM                              │  Barlow Condensed, terbesar
│ Siti Aminah                                │
│ No. RM RM-2026-001      Kamar Melati 3A    │
│ Menu: Tim DM + R. Garam                    │
│       Sayur Sop, Buah Pepaya               │
│ **PERINGATAN ALERGI: KACANG** (cetak tebal)│  hanya muncul bila ada alergen
│                          (contoh dummy)    │
└────────────────────────────────────────────┘
```
Ukuran kertas final menunggu konfirmasi printer Puskesmas.

### 3.5 Siklus Menu (Ahli Gizi / Admin)
```
┌────────────────────────────────────────────────────────────────────────┐
│ Siklus Menu 10 Hari                              [ Unggah berkas baru ]│
│ Hari   Diet            Paket                       Energi    Bahan     │
│ ────────────────────────────────────────────────────────────────────── │
│ 4      DM + R. Garam   Tim DM + R. Garam (contoh)  520 kkal  beras, ... │
│ ...                                                                    │
│ Berkas tidak valid ditolak dengan rincian; data aktif tidak berubah.   │
└────────────────────────────────────────────────────────────────────────┘
```

### 3.6 Evaluasi dan Laporan
```
┌────────────────────────────────────────────────────────────────────────┐
│ Evaluasi Model C4.5            Tab: [5-fold] [10-fold] [Blind test] [Black-box]│
├────────────────────────────────────────────────────────────────────────┤
│ Hasil latih awal CV: 98,3% (bukan akurasi final)                       │
│ Confusion matrix (satu warna bertingkat)   Metrik per kelas            │
│ Blind test: Sampel | Hasil sistem | Keputusan ahli gizi | Sesuai       │
└────────────────────────────────────────────────────────────────────────┘
```

### 3.7 Kelola Pengguna (Admin)
Tabel akun: username, peran, status; aksi tambah, ubah peran, nonaktifkan. Kata sandi tidak pernah ditampilkan.

## 4. Pesan dan Keadaan Antarmuka
- Aksi baku: **Tentukan diet**, **Setujui diet**, **Ubah diet**, **Simpan & buat etiket**, **Cetak**, **Cetak semua**. Setelah simpan: "Etiket dibuat".
- Galat berisi apa yang salah dan cara memperbaikinya (mis. "Diagnosa belum dipilih. Pilih minimal satu diagnosa agar diet bisa ditentukan.").
- Gerak otomatis hanya satu: pita diet pada pratinjau etiket terisi saat klasifikasi selesai; hormati pengaturan pengurangan gerak.
- Responsif: layar Ahli Gizi satu kolom pada layar sempit (pratinjau etiket di bagian bawah); layar Juru Masak dioptimalkan untuk tablet dan ponsel. Kontras minimal WCAG AA dan fokus keyboard terlihat.
