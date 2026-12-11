<?php

use App\Enums\JenisKelamin;
use App\Enums\KelasDiet;
use App\Enums\KelompokUmur;
use App\Enums\Peran;
use App\Enums\StatusCetak;
use App\Enums\StatusValidasi;

test('kelas diet enum is strictly closed to 8 canonical values', function (): void {
    expect(KelasDiet::values())->toBe([
        'TKTP',
        'Lambung',
        'R. Garam',
        'R. Serat',
        'DM',
        'DM + R. Garam',
        'DM + Lambung',
        'Lambung + R. Garam',
    ]);
    expect(KelasDiet::tryFrom('Diet Aneh'))->toBeNull();

    foreach (KelasDiet::cases() as $diet) {
        $tokens = $diet->visualTokens();
        expect($tokens['primary'])->toStartWith('#');
        expect($tokens['pattern'])->toStartWith('diet-pattern-');
    }
});

test('kelompok umur maps age boundaries accurately', function (): void {
    expect(KelompokUmur::fromUsia(18))->toBe(KelompokUmur::KurangDari35);
    expect(KelompokUmur::fromUsia(34))->toBe(KelompokUmur::KurangDari35);
    expect(KelompokUmur::fromUsia(35))->toBe(KelompokUmur::Antara35Dan55);
    expect(KelompokUmur::fromUsia(55))->toBe(KelompokUmur::Antara35Dan55);
    expect(KelompokUmur::fromUsia(56))->toBe(KelompokUmur::LebihDari55);
    expect(KelompokUmur::normalize('35-55'))->toBe(KelompokUmur::Antara35Dan55);
});

test('other domain enums have expected cases', function (): void {
    expect(JenisKelamin::L->label())->toBe('Laki-laki');
    expect(Peran::JuruMasak->dashboardPath())->toBe('/baki');
    expect(StatusValidasi::Approved->value)->toBe('approved');
    expect(StatusCetak::Ready->value)->toBe('ready');
});
