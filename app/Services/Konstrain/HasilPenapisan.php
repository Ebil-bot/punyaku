<?php

namespace App\Services\Konstrain;

readonly class HasilPenapisan
{
    /**
     * @param  array<int, array<string, mixed>>  $recommendedMenus
     * @param  array<int, array{menu_id: int, menu_name: string, reason: string}>  $eliminatedMenus
     * @param  array<int, string>  $warnings
     */
    public function __construct(
        public int $hariSiklus,
        public float $energyTargetKkal,
        public array $recommendedMenus,
        public array $eliminatedMenus,
        public array $warnings,
    ) {}
}
