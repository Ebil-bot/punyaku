<?php

namespace App\Actions;

use App\Enums\KelasDiet;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use App\Services\Audit\CatatAudit;
use App\Services\Klasifikasi\KlienLayananMl;

class KlasifikasiDiet
{
    public function __construct(
        private readonly KlienLayananMl $mlClient,
        private readonly CatatAudit $audit,
    ) {}

    /**
     * @return array{predicted_diet_class: KelasDiet, rule_path: array<int, string>, model_version: string, processing_ms: int}
     */
    public function execute(RekamMedisHarian $record, ?Pengguna $actor = null): array
    {
        $start = hrtime(true);

        $prediction = $this->mlClient->predict(
            kelompokUmur: $record->kelompok_umur,
            jenisKelamin: $record->jenis_kelamin,
            diagnosaMedis: $record->diagnosa_medis,
        );

        $record->update([
            'hasil_klasifikasi_diet' => $prediction['predicted_diet_class'],
        ]);

        $elapsedMs = (int) round((hrtime(true) - $start) / 1_000_000);

        $this->audit->log($actor, 'classify_diet', 'rekam_medis_harian', $record->id, [
            'pasien_id' => $record->pasien_id,
            'processing_ms' => $elapsedMs,
            'model_version' => $prediction['model_version'],
        ]);

        return [
            'predicted_diet_class' => $prediction['predicted_diet_class'],
            'rule_path' => $prediction['rule_path'],
            'model_version' => $prediction['model_version'],
            'processing_ms' => $elapsedMs,
        ];
    }
}
