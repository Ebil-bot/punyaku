# Class Diagram
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

Diagram kelas dibagi dua: aplikasi Laravel (`web/`) dan layanan algoritma Python (`ml-service/`). Entitas bersesuaian dengan 5 tabel ERD Bab 3. Perilaku bisnis ditempatkan pada kelas Action dan Service, bukan pada model.

## 1. Aplikasi Laravel — Entitas dan Hubungan

```mermaid
classDiagram
    class Pengguna {
        +int id
        +string username
        +string password_hash
        +Peran role
        +datetime created_at
    }

    class Pasien {
        +int id
        +string no_rm
        +string nama
        +int usia
        +JenisKelamin jenis_kelamin
        +string kamar
        +datetime created_at
    }

    class RekamMedisHarian {
        +int id
        +int pasien_id
        +date tanggal
        +string diagnosa_medis
        +KelompokUmur kelompok_umur
        +JenisKelamin jenis_kelamin
        +KelasDiet hasil_klasifikasi_diet
        +datetime created_at
    }

    class ResepMenu {
        +int id
        +int pasien_id
        +int siklus_menu_id
        +string nama_menu
        +KelasDiet kategori_diet
        +StatusValidasi status_validasi
        +datetime created_at
    }

    class EtiketSaji {
        +int id
        +int pasien_id
        +int resep_menu_id
        +string nomor_kamar
        +KelasDiet jenis_diet
        +string daftar_menu
        +StatusCetak status_cetak
        +datetime created_at
    }

    Pasien "1" --> "*" RekamMedisHarian : memiliki
    Pasien "1" --> "*" ResepMenu : menerima
    Pasien "1" --> "*" EtiketSaji : dicetak_untuk
    ResepMenu "1" --> "0..1" EtiketSaji : menghasilkan
```

Catatan: `Pengguna` tidak memiliki relasi kunci asing ke tabel lain; pelaku aksi dicatat di log audit berbasis berkas, dan daftar akun nonaktif dikelola pada berkas terpisah agar skema tetap 5 tabel.

## 2. Aplikasi Laravel — Enum, Action, dan Service

```mermaid
classDiagram
    class KelasDiet {
        <<enumeration>>
        TKTP
        LAMBUNG
        R_GARAM
        R_SERAT
        DM
        DM_R_GARAM
        DM_LAMBUNG
        LAMBUNG_R_GARAM
    }

    class Peran {
        <<enumeration>>
        admin
        ahli_gizi
        juru_masak
    }

    class SimpanRekamMedisHarian {
        +jalankan(data) RekamMedisHarian
    }

    class KlasifikasiDiet {
        +jalankan(rekam) HasilKlasifikasi
    }

    class SaringMenuKonstrain {
        +jalankan(rekam, parameter) HasilPenapisan
    }

    class SetujuiResep {
        +jalankan(rekam, keputusan) EtiketSaji
    }

    class CetakEtiket {
        +jalankan(etiket) EtiketSaji
    }

    class KlienLayananMl {
        +prediksi(fitur) HasilPrediksi
    }

    class HitungKebutuhanEnergi {
        +hitung(jk, beratKg, tinggiCm, usia, faktorAktivitas, faktorStres) KebutuhanEnergi
    }

    class PenapisMenu {
        +saring(kelas, tanggal, targetKkal, alergen) HasilPenapisan
    }

    class SumberSiklusMenu {
        +baca() SiklusMenu
        +validasi(berkas) bool
    }

    class CatatAudit {
        +catat(aksi, pelaku, idTerkait) void
    }

    KlasifikasiDiet ..> KlienLayananMl : memanggil
    KlasifikasiDiet ..> CatatAudit : mencatat
    SaringMenuKonstrain ..> HitungKebutuhanEnergi : memakai
    SaringMenuKonstrain ..> PenapisMenu : memakai
    PenapisMenu ..> SumberSiklusMenu : membaca
    PenapisMenu ..> KelasDiet : memakai
    SetujuiResep ..> CatatAudit : mencatat
    SetujuiResep ..> KelasDiet : memakai
    CetakEtiket ..> CatatAudit : mencatat
```

Nilai enum `KelasDiet` yang disimpan pada basis data dan ditampilkan berupa teks label sah: `TKTP`, `Lambung`, `R. Garam`, `R. Serat`, `DM`, `DM + R. Garam`, `DM + Lambung`, `Lambung + R. Garam` (nama kasus pada diagram: `TKTP`, `LAMBUNG`, `R_GARAM`, `R_SERAT`, `DM`, `DM_R_GARAM`, `DM_LAMBUNG`, `LAMBUNG_R_GARAM`).

## 3. Layanan Algoritma (Python)

```mermaid
classDiagram
    class NormalisasiDiagnosa {
        +normalisasi(teks) list
        +kelompok_umur(usia) str
    }

    class PohonC45 {
        +latih(data, seed) void
        +prediksi(fitur) HasilPrediksi
        +ekspor_aturan() list
    }

    class Evaluator {
        +cross_validate(data, folds, seed) HasilEvaluasi
        +confusion_matrix(hasil) dict
    }

    class PenyimpanModel {
        +simpan(model, versi) void
        +muat() PohonC45
    }

    class ApiInternal {
        +predict()
        +train()
        +evaluate()
        +model()
    }

    ApiInternal ..> PohonC45 : memakai
    ApiInternal ..> Evaluator : memakai
    ApiInternal ..> PenyimpanModel : memuat
    PohonC45 ..> NormalisasiDiagnosa : memakai
    Evaluator ..> PohonC45 : melatih
```

Modul `PohonC45`, `NormalisasiDiagnosa`, dan `Evaluator` tidak mengimpor kode web atau basis data, sehingga skrip penelitian dan layanan memakai kode yang sama.
