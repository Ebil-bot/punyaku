<?php

use App\Enums\JenisKelamin;
use App\Services\Konstrain\HitungKebutuhanEnergi;

test('harris benedict formula matches Bab 2.2.3 for male and female', function (): void {
    $service = new HitungKebutuhanEnergi;

    // Pria: 66.5 + (13.75 * 70) + (5.003 * 170) - (6.75 * 40) = 66.5 + 962.5 + 850.51 - 270 = 1609.51
    $pria = $service->hitung(JenisKelamin::L, 70, 170, 40, 1.2, 1.0);
    expect($pria->bmr)->toBe(1609.51);
    expect($pria->tee)->toBe(1931.0);

    // Wanita: 655.1 + (9.563 * 62) + (1.850 * 155) - (4.676 * 45) = 655.1 + 592.906 + 286.75 - 210.42 = 1324.336 -> 1324.34
    $wanita = $service->hitung(JenisKelamin::P, 62, 155, 45, 1.2, 1.0);
    expect($wanita->bmr)->toBe(1324.34);
    expect($wanita->tee)->toBe(1589.0);
});

test('stress factor defaults to 1.0 and invalid anthropometry throws', function (): void {
    $service = new HitungKebutuhanEnergi;
    $res = $service->hitung(JenisKelamin::P, 55, 158, 30);
    expect($res->faktorStres)->toBe(1.0);
    expect($res->faktorAktivitas)->toBe(1.2);

    expect(fn () => $service->hitung(JenisKelamin::L, 0, 170, 30))
        ->toThrow(InvalidArgumentException::class);
});
