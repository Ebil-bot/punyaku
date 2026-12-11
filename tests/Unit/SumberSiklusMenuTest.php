<?php

use App\Services\Konstrain\MenuCycleInvalidException;
use App\Services\Konstrain\SumberSiklusMenu;

test('reads valid 10-day menu cycle and rejects invalid upload without altering active file', function (): void {
    isolateNutriCareFiles();
    $sumber = new SumberSiklusMenu;
    $active = $sumber->read();
    expect($active['paket'])->not->toBeEmpty();

    $invalidJson = json_encode(['versi' => '', 'paket' => [['id' => -1, 'hari' => 99]]]);
    expect(fn () => $sumber->replaceFromJsonString((string) $invalidJson))
        ->toThrow(MenuCycleInvalidException::class);

    $after = $sumber->read();
    expect($after['versi'])->toBe($active['versi']);
    expect(count($after['paket']))->toBe(count($active['paket']));
});
