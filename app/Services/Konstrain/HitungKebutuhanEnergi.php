<?php

namespace App\Services\Konstrain;

use App\Enums\JenisKelamin;
use InvalidArgumentException;

class HitungKebutuhanEnergi
{
    /**
     * Compute Harris-Benedict BMR (Bab 2.2.3 Skripsi) and TEE = BMR * AF * SF.
     *
     * Pria  : BMR = 66.5 + (13.75 * BB) + (5.003 * TB) - (6.75 * U)
     * Wanita: BMR = 655.1 + (9.563 * BB) + (1.850 * TB) - (4.676 * U)
     */
    public function hitung(
        JenisKelamin $jk,
        float $beratKg,
        float $tinggiCm,
        int $usiaTahun,
        float $faktorAktivitas = 1.2,
        float $faktorStres = 1.0,
    ): KebutuhanEnergi {
        if ($beratKg <= 0 || $tinggiCm <= 0 || $usiaTahun < 0) {
            throw new InvalidArgumentException('Berat badan, tinggi badan, dan usia harus valid.');
        }

        $bmr = match ($jk) {
            JenisKelamin::L => 66.5 + (13.75 * $beratKg) + (5.003 * $tinggiCm) - (6.75 * $usiaTahun),
            JenisKelamin::P => 655.1 + (9.563 * $beratKg) + (1.850 * $tinggiCm) - (4.676 * $usiaTahun),
        };

        $bmrRounded = round($bmr, 2);
        $teeRounded = round($bmr * $faktorAktivitas * $faktorStres, 0);

        return new KebutuhanEnergi(
            bmr: $bmrRounded,
            tee: $teeRounded,
            faktorAktivitas: $faktorAktivitas,
            faktorStres: $faktorStres,
        );
    }
}
