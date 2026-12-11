# Low-Level Design (LLD)
# Sistem Informasi Penyeleksi Kebutuhan Menu Gizi Pasien Rawat Inap (NutriCare)

Pembagian kode: **`ml-service/`** (Python, algoritma C4.5 murni) dan **`web/`** (Laravel: Actions, Services, Enums, Models, Livewire). Teknologi: Laravel dan MySQL 8 diputuskan; lainnya berstatus rekomendasi.

## 1. Layanan Algoritma (`ml-service/`, Python)

### 1.1 C4.5 Classifier Module (`ml-service/c45/`)
- **`train_c45_model(dataset_path: str) -> PohonC45`**
  - Membaca dataset register gizi Puskesmas Pragaan (Oktober 2026, 405 baris, sampel latih 182 baris usia 18–60 tahun), menghitung *Entropy*, *Information Gain*, dan *Gain Ratio* berdasarkan fitur model: **Kelompok Umur** (<35 / 35–55 / >55), **Jenis Kelamin** (L/P), dan **Diagnosa Medis**. Cabang bersifat multi-nilai untuk fitur kategorikal; tersedia pruning. Hasil latih awal cross-validation 5-fold dan 10-fold sama-sama 98,3%.
  - Model disimpan sebagai berkas JSON berversi (versi, tanggal latih, ringkasan data, benih acak).
- **`predict_diet_class(features: dict) -> tuple[str, list]`**
  - Menerima kamus fitur pasien (`kelompok_umur`, `jenis_kelamin` [L/P], `diagnosa_medis`), melakukan inferensi pada pohon keputusan C4.5, dan mengembalikan `(predicted_diet_class, rule_path)` dengan waktu respons <2 detik (anggaran usulan ≤ 500 ms).
- **`evaluate_cross_validation(dataset_path: str, folds: int, seed: int) -> HasilEvaluasi`**
  - Stratified k-fold (5 dan 10), confusion matrix, serta precision, recall, dan F1 per kelas. Hasil dibandingkan terhadap hasil latih awal 98,3% dan dilaporkan sebagai hasil latih, bukan akurasi final.
- **`export_rules(model) -> list[str]`**
  - Mengekspor aturan if-then dari pohon terlatih untuk dibandingkan dengan aturan referensi pada 1.3.

### 1.2 Preprocessing (`ml-service/preprocessing/`)
- **`normalisasi_diagnosa(teks: str) -> list[str]`**: mengubah teks diagnosa menjadi token baku (mis. `DM`, `HT`, `Gastritis`, `GEA`). Fungsi yang sama dipakai saat pelatihan dan inferensi.
- **`kelompok_umur(usia: int) -> str`**: menghasilkan `<35`, `35–55`, atau `>55`.

#### 1.2.1 Daftar Diagnosa Baku & Aturan Kombinasi
- **Diagnosa Tunggal Baku (Input Dropdown / Tag):**
  - `DM` (sinonim: `Diabetes`, `Diabetes Melitus`, `DM Tipe 2`)
  - `HT` (sinonim: `Hipertensi`)
  - `Gastritis`
  - `GERD`
  - `GEA` (sinonim: `Gastroenteritis`)
  - `CVA` (Stroke)
  - `Tumor`
  - Diagnosa lain non-spesifik yang mengarah ke `TKTP`: `Obs. Febris`, `DHF`, `Bumil`, `Pneumonia`, `ISPA`, `Dispepsia`, dan lainnya.
- **Aturan Kombinasi:** Dua diagnosa baku digabung dengan pemisah `+` sesuai urutan prioritas pada aturan referensi (contoh: `DM + HT`, `DM + Gastritis`, `Gastritis + HT`). Bila terdapat >2 diagnosa sekaligus, cabang referensi memprioritaskan pasangan kombinasi yang ada di `KelasDiet`; penyesuaian klinis lanjutan ditangani pada tahap validasi Ahli Gizi (*draft — konfirmasi akhir saat peninjauan dataset*).

### 1.3 Aturan Referensi (Rule-Based IF-ELSE Hasil Latih Awal)
Pohon keputusan didominasi oleh fitur diagnosa medis. Aturan berikut adalah **representasi referensi** hasil latih awal; aturan hasil ekspor `export_rules` pada model terlatih dibandingkan terhadapnya, dan selisihnya dibahas sebagai temuan penelitian.
```python
def classify_diet_c45(diagnosa: str, kelompok_umur: str, jenis_kelamin: str) -> str:
    diag = diagnosa.strip().lower()
    # Aturan Kombinasi (harus memenuhi kedua kondisi diagnosa)
    if ("dm" in diag or "diabetes" in diag) and ("ht" in diag or "hipertensi" in diag):
        return "DM + R. Garam"
    elif ("dm" in diag or "diabetes" in diag) and "gastritis" in diag:
        return "DM + Lambung"
    elif "gastritis" in diag and ("ht" in diag or "hipertensi" in diag):
        return "Lambung + R. Garam"
    # Aturan Diagnosa Tunggal
    elif "gastritis" in diag or "gerd" in diag:
        return "Lambung"
    elif "gea" in diag or "gastroenteritis" in diag:
        return "R. Serat"
    elif "dm" in diag or "diabetes" in diag:
        return "DM"
    elif "ht" in diag or "hipertensi" in diag or "cva" in diag or "tumor" in diag:
        return "R. Garam"
    else:
        # Diagnosa lain (Obs. Febris, DHF, Bumil, pneumonia, ISPA, dll.) -> TKTP
        return "TKTP"
```
*(Catatan: Fitur klinis seperti GDS, tekanan darah detail, BB/TB/IMT, dan asam urat belum menjadi input model saat ini dan ditempatkan sebagai rencana pengembangan tahap berikutnya).*

### 1.4 API Internal Layanan ML (`ml-service/api/`)
| Endpoint | Fungsi |
|---|---|
| `POST /predict` | Prediksi diet dan rule path |
| `POST /train` | Latih ulang dari dataset anonim |
| `POST /evaluate` | Jalankan CV 5 atau 10 fold |
| `GET /model` | Versi dan ringkasan model aktif |

Seluruh endpoint menolak permintaan tanpa header token bersama dan tidak dibuka ke jaringan luar.

## 2. Aplikasi Laravel (`web/`)

### 2.1 Enums (`app/Enums/`)
- **`KelasDiet`** (backed enum): `TKTP`, `Lambung`, `R. Garam`, `R. Serat`, `DM`, `DM + R. Garam`, `DM + Lambung`, `Lambung + R. Garam`. Nilai di luar daftar ini ditolak di batas sistem; pencocokan memakai `match` yang menyeluruh.
- **`KelompokUmur`**: `<35`, `35–55`, `>55`. **`JenisKelamin`**: `L`, `P`. **`Peran`**: `admin`, `ahli_gizi`, `juru_masak`. **`StatusValidasi`**: `pending`, `approved`. **`StatusCetak`**: `ready`, `printed`.

### 2.2 Actions (`app/Actions/`) — satu kelas per kasus penggunaan
| Action | Tugas | Aturan |
|---|---|---|
| `SimpanRekamMedisHarian` | Menyimpan register gizi; kelompok umur dari usia | Validasi Form Request, otorisasi Policy |
| `KlasifikasiDiet` | Memanggil layanan ML, menyimpan `hasil_klasifikasi_diet`, mengukur `processing_ms` | Galat/timeout menghasilkan pengecualian khusus, bukan layar kosong |
| `SaringMenuKonstrain` | Menjalankan Harris-Benedict dan penapisan Lapis 2 | Mengembalikan menu dan daftar eliminasi dengan alasan |
| `SetujuiResep` | Menyimpan `resep_menu` (`approved`) dan `etiket_saji` (`ready`) dalam satu transaksi | Bila diet berbeda dari hasil model, catatan alasan wajib |
| `CetakEtiket` | Mengubah `status_cetak` menjadi `printed` | Hanya etiket `ready` |

Semua jalur memakai tahap yang sama: validasi, otorisasi, Action, respons dengan satu bentuk galat.

### 2.3 Services (`app/Services/`)
- **`Klasifikasi/KlienLayananMl`**: satu kelas konkret yang memanggil `POST /predict` dengan token bersama dan batas waktu (`ML_TIMEOUT_MS`, usulan 1000). Bukan antarmuka dengan banyak implementasi.
- **`Konstrain/HitungKebutuhanEnergi`**
  - `hitung(JenisKelamin $jk, float $beratKg, float $tinggiCm, int $usiaTahun, float $faktorAktivitas = 1.2, float $faktorStres = 1.0): KebutuhanEnergi`
  - Menghitung BMR menurut rumus Harris-Benedict pada Bab 2.2.3 skripsi (bagian 4 di bawah), lalu `TEE = BMR × AF × SF`.
  - **Opsi Faktor Aktivitas (`AF`, *draft*):** `1.2` (tirah baring), `1.3` (aktivitas ringan / mobilisasi di kamar), `1.4` (aktivitas sedang).
  - **Opsi Faktor Stres (`SF`, *draft*):** `1.0` (tanpa stres metabolik / default), `1.1–1.3` (infeksi ringan–sedang / pasca-tindakan).
- **`Konstrain/PenapisMenu`**
  - `saring(KelasDiet $kelas, CarbonImmutable $tanggal, float $targetKkal, array $alergen): HasilPenapisan`
  - Menentukan hari siklus dari `SIKLUS_MENU_TANGGAL_MULAI` (hari ke-1 sampai ke-10, berulang), memilih paket yang `kategori_diet`-nya sama dengan kelas diet, membuang paket yang bahannya memuat alergen (dengan alasan), dan mengurutkan sisanya menurut kedekatan energi terhadap target.
  - *(Catatan: Toleransi kalori $\pm 10\%$ merupakan usulan — belum diputuskan. Selama belum diputuskan, selisih energi ditampilkan dan dipakai untuk pengurutan, bukan untuk membuang menu).*
  - Bila paket untuk kombinasi diet tidak tersedia pada siklus, hasil kosong disertai peringatan agar Ahli Gizi memilih manual.
- **`Konstrain/SumberSiklusMenu`**: membaca dan memvalidasi berkas siklus menu; menolak berkas berstruktur salah tanpa mengubah data aktif.
- **`Audit/CatatAudit`**: menulis ke kanal log `audit` (ID, aksi, waktu, pelaku; tanpa data klinis mentah).

### 2.4 Struktur Berkas Siklus Menu (`SumberSiklusMenu`)
```json
{
  "versi": "contoh",
  "paket": [
    {
      "id": 104,
      "hari": 4,
      "kategori_diet": "DM + R. Garam",
      "nama_paket": "Tim DM + R. Garam (Contoh Dummy)",
      "komponen": ["Tim DM + R. Garam (Contoh Dummy)", "Sayur Sop (Contoh Dummy)", "Buah Pepaya (Contoh Dummy)"],
      "bahan": ["beras", "ayam", "wortel"],
      "energi_kkal": 520
    }
  ]
}
```
`id` inilah yang disimpan di `resep_menu.siklus_menu_id`. Pembagian per waktu makan (*pagi/siang/sore*) berstatus *draft — belum diputuskan* (saat ini 1 baris `resep_menu` mewakili paket menu harian pasien).

### 2.4.1 Skema Berkas Data Non-Tabel Lainnya (*Draft*)
- **Dataset Register Gizi (`data/register_gizi_anonim.csv`):** Kolom minimal: `usia` (int, difilter `18–60` untuk 182 baris sampel latih), `kelompok_umur` (`<35`/`35–55`/`>55`), `jenis_kelamin` (`L`/`P`), `diagnosa_medis` (teks), `kelas_diet` (label target `KelasDiet`).
- **Daftar Akun Nonaktif (`storage/app/akun_nonaktif.json`):** `{"disabled_user_ids": [4, 7], "updated_at": "2026-10-06T10:00:00Z"}` agar status nonaktif berjalan tanpa menambah kolom pada tabel `pengguna`.
- **Log Audit (`storage/logs/audit-YYYY-MM-DD.log`, JSON-lines):** `{"ts": "...", "actor_id": 2, "role": "ahli_gizi", "action": "validate_prescription", "target_type": "resep_menu", "target_id": 31, "meta": {"record_id": 12, "diet_changed": false}}` (tanpa data klinis mentah).
- **Berkas Evaluasi (`storage/app/evaluasi/`):**
  - `cv_summary.json`: hasil CV 5-fold & 10-fold, confusion matrix, precision/recall/F1 per kelas, versi model & data, seed.
  - `blind_test.json`: array `{sample_id, system_diet, expert_diet, agreed, note, evaluated_at}`.
  - `blackbox_rekap.json`: array `{modul_no, nama_modul, total_uji, lulus, gagal, tanggal_uji}`.

### 2.5 Models dan Database (5 Tabel ERD Bab 3, MySQL 8)
Model Eloquent untuk tabel: `pengguna` (Manajemen user & RBAC), `pasien` (Identitas pasien), `rekam_medis_harian` (Register gizi & hasil klasifikasi C4.5), `resep_menu` (Siklus menu & rekomendasi gizi), `etiket_saji` (Cetak label etiket baki saji untuk juru masak).
- `$table` ditetapkan eksplisit; `UPDATED_AT = null`; model `Pengguna` memakai `username` dan `password_hash` untuk autentikasi.
- Jejak perubahan diet oleh pakar: bandingkan `rekam_medis_harian.hasil_klasifikasi_diet` dengan `resep_menu.kategori_diet`.

### 2.6 Antarmuka (Livewire dan Blade)
`AntreanPasien`, `LembarPasien` (stepper Register, Diet, Menu, Validasi), `PratinjauEtiket`, `DaftarBaki`, `SiklusMenu`, `LaporanEvaluasi`, `KelolaPengguna`. Tampilan cetak etiket memakai gaya `@media print` dengan versi monokrom berpola.

## 3. Penanganan Galat
| Kondisi | Kode galat | Perilaku |
|---|---|---|
| Validasi gagal | `validation_failed` (422) | Pesan perbaikan per kolom |
| Tidak terautentikasi / tidak berhak | `unauthenticated` (401) / `forbidden` (403) | Pesan jelas, tanpa membocorkan detail |
| Layanan ML gagal atau lewat batas waktu | `ml_service_unavailable` (503) | Antarmuka menawarkan diet manual |
| Berkas siklus menu tidak valid | `menu_cycle_invalid` (422) | Rincian kesalahan, data aktif tidak berubah |

## 4. Algorithms & Formulas
- **Entropy:** $Entropy(S) = \sum_{i=1}^{c} -p_i \log_2 p_i$
- **Information Gain:** $Gain(S, A) = Entropy(S) - \sum_{v \in Values(A)} \frac{|S_v|}{|S|} Entropy(S_v)$
- **Split Information:** $SplitInfo(S, A) = -\sum_{v \in Values(A)} \frac{|S_v|}{|S|} \log_2 \frac{|S_v|}{|S|}$
- **Gain Ratio:** $GainRatio(S, A) = \frac{Gain(S, A)}{SplitInfo(S, A)}$
- **BMR Harris-Benedict (Bab 2.2.3 Skripsi):**
  - Pria: $BMR = 66{,}5 + (13{,}75 \times BB) + (5{,}003 \times TB) - (6{,}75 \times U)$
  - Wanita: $BMR = 655{,}1 + (9{,}563 \times BB) + (1{,}850 \times TB) - (4{,}676 \times U)$
  - *(dengan $BB$ = berat badan kg, $TB$ = tinggi badan cm, $U$ = usia tahun)*
- **Total Energy Expenditure:** $TEE = BMR \times AF \times SF$ *(dengan $AF$ = faktor aktivitas, $SF$ = faktor stres patologis default $1{,}0$)*
- **Cross-Validation Awal:** 5-fold dan 10-fold CV sebesar 98,3% (hasil latih awal, bukan akurasi final).
