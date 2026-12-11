<?php

namespace App\Actions;

use App\Enums\KelasDiet;
use App\Models\Pasien;
use App\Services\Konstrain\HasilPenapisan;
use App\Services\Konstrain\HitungKebutuhanEnergi;
use App\Services\Konstrain\KebutuhanEnergi;
use App\Services\Konstrain\PenapisMenu;
use Carbon\CarbonImmutable;

class SaringMenuKonstrain
{
    public function __construct(
        private readonly HitungKebutuhanEnergi $hitungEnergi,
        private readonly PenapisMenu $penapisMenu,
    ) {}

    /**
     * Run Stage 2 constraint filtering using transient anthropometric & allergen parameters.
     *
     * @param  array<int, string>  $alergen
     * @return array{kebutuhan_energi: KebutuhanEnergi, penapisan: HasilPenapisan}
     */
    public function execute(
        Pasien $pasien,
        KelasDiet $kelasDiet,
        CarbonImmutable $tanggal,
        float $beratKg = 58.0,
        float $tinggiCm = 160.0,
        float $faktorAktivitas = 1.2,
        float $faktorStres = 1.0,
        array $alergen = [],
    ): array {
        $energi = $this->hitungEnergi->hitung(
            jk: $pasien->jenis_kelamin,
            beratKg: $beratKg,
            tinggiCm: $tinggiCm,
            usiaTahun: $pasien->usia,
            faktorAktivitas: $faktorAktivitas,
            faktorStres: $faktorStres,
        );

        $penapisan = $this->penapisMenu->saring(
            kelas: $kelasDiet,
            tanggal: $tanggal,
            targetKkal: $energi->tee,
            alergen: $alergen,
        );

        return [
            'kebutuhan_energi' => $energi,
            'penapisan' => $penapisan,
        ];
    }
}
