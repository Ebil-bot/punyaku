# Data Flow Diagram (DFD)
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

## 1. DFD Level 0 (Context Diagram)
Diagram konteks menggambarkan interaksi entitas eksternal dengan sistem NutriCare Puskesmas Pragaan.

```mermaid
graph TD
    %% External Entities
    AG["Ahli Gizi / Nutrisionis"]
    JM["Juru Masak / Dapur"]
    ADM["Admin"]
    SIMPUS["SIMPUS / RME (Sistem Eksternal)"]

    %% System
    SYSTEM(("NutriCare System"))

    %% Flows
    SIMPUS -->|"Data Register Gizi / Pasien"| SYSTEM
    ADM -->|"Kelola Akun, Pengguna & Siklus Menu"| SYSTEM
    AG -->|"Input Register Gizi, Parameter Sementara, Validasi Diet & Menu"| SYSTEM
    JM -->|"Permintaan Cetak Etiket Saji"| SYSTEM

    SYSTEM -->|"Laporan Gizi, Hasil Evaluasi & Rule Path"| AG
    SYSTEM -->|"Label Etiket Baki Saji (etiket_saji)"| JM
    SYSTEM -->|"Konfigurasi Sistem & Log Audit"| ADM
```

## 2. DFD Level 1 (Process Decomposition)
Diagram level 1 merinci proses utama dalam sistem NutriCare dan seimbang (*balanced*) dengan Level 0: Autentikasi (`1.0`), Pengelolaan Register Gizi (`2.0`), Klasifikasi C4.5 Lapis 1 (`3.0`), Penapisan Menu Konstrain Lapis 2 (`4.0`), Validasi Ahli Gizi (`5.0`), Pencetakan Etiket (`6.0`), Manajemen Akun Pengguna (`7.0`), Manajemen Siklus Menu (`8.0`), serta Evaluasi Model & Blind Test (`9.0`). Penyimpanan `D1–D5` adalah 5 tabel ERD Bab 3; `D6–D8` adalah berkas data (bukan tabel).

```mermaid
graph TD
    %% External Entities
    AG["Ahli Gizi"]
    JM["Juru Masak"]
    ADM["Admin"]
    SIMPUS["SIMPUS / RME"]

    %% Data Stores (tabel)
    D1[("D1 pengguna")]
    D2[("D2 pasien")]
    D3[("D3 rekam_medis_harian")]
    D4[("D4 resep_menu")]
    D5[("D5 etiket_saji")]

    %% Data Stores (berkas)
    D6[("D6 Berkas Siklus Menu 10 Hari")]
    D7[("D7 Log Audit & Daftar Nonaktif")]
    D8[("D8 Model C4.5 dan Data Evaluasi")]

    %% Processes
    P1["1.0 Manajemen Autentikasi"]
    P2["2.0 Pengelolaan Pasien dan Register Gizi"]
    P3["3.0 Klasifikasi C4.5 Lapis 1"]
    P4["4.0 Penapisan Konstrain Lapis 2"]
    P5["5.0 Validasi Ahli Gizi"]
    P6["6.0 Cetak Etiket Saji"]
    P7["7.0 Manajemen Akun Pengguna"]
    P8["8.0 Manajemen Siklus Menu 10 Hari"]
    P9["9.0 Evaluasi Model dan Blind Test"]

    %% Flows
    AG -->|"Login"| P1
    JM -->|"Login"| P1
    ADM -->|"Login"| P1
    D1 -->|"Akun dan Hash"| P1
    D7 -->|"Cek Status Nonaktif"| P1
    P1 -->|"Catat Login"| D7

    ADM -->|"Tambah / Ubah Peran / Nonaktifkan"| P7
    P7 -->|"Simpan Akun"| D1
    P7 -->|"Catat Perubahan dan Status"| D7
    D7 -->|"Log Audit"| ADM

    SIMPUS -->|"Data Pasien dan Register Gizi"| P2
    AG -->|"Input / Update Register Gizi"| P2
    ADM -->|"Input / Lihat Pasien"| P2
    P2 -->|"Simpan Data Pasien"| D2
    P2 -->|"Simpan Data Register"| D3

    D3 -->|"Ambil Data Register"| P3
    D8 -->|"Model Aktif"| P3
    P3 -->|"Kelas Diet Sah + Rule Path (<2s)"| D3
    P3 -->|"Catat Waktu Proses"| D7

    D3 -->|"Kelas Diet dan Pasien"| P4
    AG -->|"Parameter Sementara: BB, TB, Aktivitas, Stres, Alergen"| P4
    D6 -->|"Paket Menu per Hari"| P4
    P4 -->|"Rekomendasi Menu dan Alasan Eliminasi"| P5

    AG -->|"Setujui atau Ubah Diet dan Menu"| P5
    P5 -->|"Simpan Resep Menu approved"| D4
    P5 -->|"Catat Perubahan Diet dan Alasan"| D7

    D4 -->|"Menu Disetujui"| P6
    P6 -->|"Generate Etiket"| D5
    D5 -->|"Cetak Label + Peringatan Alergi Tebal"| JM
    P6 -->|"Catat Cetak"| D7

    AG -->|"Lihat / Unggah Siklus Menu"| P8
    ADM -->|"Unggah Siklus Menu Tervalidasi"| P8
    P8 -->|"Baca / Perbarui Berkas"| D6
    P8 -->|"Catat Pembaruan Siklus"| D7

    AG -->|"Jalankan CV & Input Blind Test"| P9
    ADM -->|"Lihat Laporan & Rekap Black-Box"| P9
    D8 -->|"Hasil Evaluasi, Confusion Matrix, Blind Test"| P9
    P9 -->|"Simpan Hasil Evaluasi"| D8
    P9 -->|"Laporan Gizi & Evaluasi"| AG
```

Catatan: parameter sementara (BB, TB, faktor aktivitas, faktor stres, alergen) hanya mengalir ke proses `4.0` dan tidak masuk ke penyimpanan `D1–D5`.
