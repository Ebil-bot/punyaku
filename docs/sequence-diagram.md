# Sequence Diagram
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

Diagram sekuens menggambarkan alur kerja mulai dari login, input data register gizi, eksekusi klasifikasi C4.5 (Lapis 1) oleh layanan ML, penapisan menu konstrain (Lapis 2) di Laravel, validasi oleh Ahli Gizi, hingga pencetakan etiket baki saji oleh Juru Masak.

## 1. Login dan Input Register Gizi

```mermaid
sequenceDiagram
    autonumber
    actor AG as Ahli Gizi
    participant WEB as Laravel (Web dan Action)
    participant DB as MySQL (5 Tabel)
    participant LOG as Log Audit (Berkas)

    AG->>WEB: Login (username, password)
    WEB->>DB: SELECT pengguna WHERE username
    DB-->>WEB: Akun dan password_hash
    WEB->>LOG: Catat login
    WEB-->>AG: Sesi aktif dan halaman sesuai peran

    AG->>WEB: Simpan register gizi (tanggal, kelompok umur, JK, diagnosa)
    WEB->>DB: INSERT INTO rekam_medis_harian
    DB-->>WEB: Data tersimpan
    WEB-->>AG: Konfirmasi dan lembar pasien siap
```

## 2. Alur Dual-Stage, Validasi, dan Cetak Etiket (<2 detik)

```mermaid
sequenceDiagram
    autonumber
    actor AG as Ahli Gizi
    participant WEB as Laravel (Web dan Action)
    participant ML as Layanan ML (C4.5)
    participant DB as MySQL (5 Tabel)
    participant FS as Berkas (Siklus Menu, Log Audit)
    actor JM as Juru Masak

    Note over AG, JM: Alur Proses Dual-Stage dan Cetak Etiket (<2 detik)

    AG->>WEB: Klik Tentukan diet (kirim parameter sementara: BB, TB, aktivitas, stres, alergen)
    WEB->>ML: POST /predict (kelompok umur, JK, diagnosa)

    alt Layanan ML menjawab
        ML-->>WEB: Kelas diet sah dan rule path (mis. DM + R. Garam)
        WEB->>DB: UPDATE rekam_medis_harian.hasil_klasifikasi_diet
    else Layanan ML gagal atau lewat batas waktu
        ML--xWEB: Timeout atau galat
        WEB-->>AG: Galat jelas (503) dan pilihan diet manual
        AG->>WEB: Pilih diet manual dari daftar diet sah
    end

    WEB->>FS: Baca siklus menu 10 hari
    FS-->>WEB: Paket menu per hari
    WEB->>WEB: Harris-Benedict (BMR, TEE) dan saring alergen (Lapis 2)
    WEB->>FS: Catat waktu proses (processing_ms)
    WEB-->>AG: Rekomendasi diet/manual, rule path (bila ada), menu, alasan eliminasi, waktu proses

    AG->>WEB: Tinjau lalu klik Simpan dan buat etiket (ubahan diet disertai catatan)
    WEB->>DB: INSERT INTO resep_menu (approved) dan etiket_saji (ready)
    DB-->>WEB: Berhasil disimpan
    WEB->>FS: Catat validasi (record_id ↔ resep_menu_id) dan alasan perubahan diet
    WEB-->>AG: Etiket dibuat

    Note over JM, WEB: Waktu Pengambilan Etiket oleh Dapur
    JM->>WEB: Buka daftar baki hari ini
    WEB->>DB: SELECT etiket_saji WHERE status_cetak = ready
    DB-->>WEB: Data etiket pasien
    WEB-->>JM: Tiket baki per kamar dan pratinjau etiket
    JM->>WEB: Klik Cetak / Cetak semua
    WEB->>DB: UPDATE etiket_saji SET status_cetak = printed
    WEB->>FS: Catat cetak (timestamp printed_at di log audit)
    WEB-->>JM: Label etiket baki saji siap dicetak (dengan peringatan alergi tebal bila ada)
```

## 3. Kelola Siklus Menu 10 Hari dan Evaluasi Model / Blind Test

```mermaid
sequenceDiagram
    autonumber
    actor ADM as Admin / Ahli Gizi
    participant WEB as Laravel (Action dan Service)
    participant ML as Layanan ML (C4.5)
    participant FS as Berkas (Siklus Menu, Evaluasi, Log Audit)

    ADM->>WEB: Unggah berkas siklus menu 10 hari baru
    WEB->>WEB: Validasi struktur JSON dan KelasDiet
    alt Berkas valid
        WEB->>FS: Simpan siklus menu aktif baru dan catat audit
        WEB-->>ADM: Siklus menu diperbarui
    else Berkas tidak valid
        WEB-->>ADM: Galat 422 dengan rincian (data aktif tidak berubah)
    end

    ADM->>WEB: Jalankan evaluasi CV (5-fold / 10-fold)
    WEB->>ML: POST /evaluate (folds, seed)
    ML-->>WEB: Akurasi, confusion matrix, metrik per kelas
    WEB->>FS: Simpan hasil evaluasi dan tampilkan di Laporan
    WEB-->>ADM: Ringkasan evaluasi tampil (98,3% ditandai hasil latih awal)

    ADM->>WEB: Catat sampel blind test ahli gizi (30–50 sampel)
    WEB->>FS: Simpan entri ke berkas data evaluasi blind test
    WEB-->>ADM: Rekap kesesuaian pakar diperbarui
```
