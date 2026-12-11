<?php

use App\Enums\KelasDiet;
use App\Services\Konstrain\PenapisMenu;
use App\Services\Konstrain\SumberSiklusMenu;
use Carbon\CarbonImmutable;

test('filters 10-day cycle and eliminates allergen packages with explicit reason', function (): void {
    isolateNutriCareFiles();
    config()->set('nutricare.siklus_menu_tanggal_mulai', '2026-10-01');
    $penapis = new PenapisMenu(new SumberSiklusMenu);

    // 2026-10-04 = cycle day 4
    $result = $penapis->saring(
        kelas: KelasDiet::DM_RGaram,
        tanggal: CarbonImmutable::parse('2026-10-04'),
        targetKkal: 1650,
        alergen: ['kacang'],
    );

    expect($result->hariSiklus)->toBe(4);
    expect($result->recommendedMenus)->not->toBeEmpty();
    expect($result->eliminatedMenus)->not->toBeEmpty();
    expect($result->eliminatedMenus[0]['reason'])->toContain('kacang');
});

test('emits warning when no menu matches after allergen elimination', function (): void {
    isolateNutriCareFiles();
    $sumber = new SumberSiklusMenu;
    $sumber->replaceFromJsonString((string) json_encode([
        'versi' => 'test-empty',
        'paket' => [
            [
                'id' => 1,
                'hari' => 1,
                'kategori_diet' => 'TKTP',
                'nama_paket' => 'Nasi Ayam Kacang',
                'komponen' => ['Nasi', 'Ayam Kacang'],
                'bahan' => ['beras', 'ayam', 'kacang'],
                'energi_kkal' => 600,
            ],
        ],
    ]));

    $penapis = new PenapisMenu($sumber);
    $result = $penapis->saring(
        kelas: KelasDiet::TKTP,
        tanggal: CarbonImmutable::parse('2026-10-01'),
        targetKkal: 1800,
        alergen: ['kacang'],
    );

    expect($result->recommendedMenus)->toBeEmpty();
    expect($result->eliminatedMenus)->toHaveCount(1);
    expect($result->warnings)->not->toBeEmpty();
});
