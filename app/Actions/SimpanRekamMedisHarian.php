<?php

namespace App\Actions;

use App\Enums\JenisKelamin;
use App\Enums\KelompokUmur;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use App\Services\Audit\CatatAudit;

class SimpanRekamMedisHarian
{
    public function __construct(
        private readonly CatatAudit $audit,
    ) {}

    /**
     * @param  array{tanggal: string, diagnosa_medis: string, kelompok_umur?: string|null, jenis_kelamin?: string|null}  $data
     */
    public function execute(Pasien $pasien, array $data, ?Pengguna $actor = null): RekamMedisHarian
    {
        $ku = isset($data['kelompok_umur']) && trim((string) $data['kelompok_umur']) !== ''
            ? KelompokUmur::normalize((string) $data['kelompok_umur'])
            : KelompokUmur::fromUsia($pasien->usia);

        $jk = isset($data['jenis_kelamin']) && trim((string) $data['jenis_kelamin']) !== ''
            ? JenisKelamin::from(strtoupper(trim((string) $data['jenis_kelamin'])))
            : $pasien->jenis_kelamin;

        $record = RekamMedisHarian::query()->create([
            'pasien_id' => $pasien->id,
            'tanggal' => $data['tanggal'],
            'diagnosa_medis' => trim($data['diagnosa_medis']),
            'kelompok_umur' => $ku,
            'jenis_kelamin' => $jk,
            'hasil_klasifikasi_diet' => null,
        ]);

        $this->audit->log($actor, 'create_record', 'rekam_medis_harian', $record->id, [
            'pasien_id' => $pasien->id,
        ]);

        return $record;
    }
}
