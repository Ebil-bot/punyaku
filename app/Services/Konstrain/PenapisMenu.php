<?php

namespace App\Services\Konstrain;

use App\Enums\KelasDiet;
use Carbon\CarbonImmutable;

class PenapisMenu
{
    public function __construct(
        private readonly SumberSiklusMenu $sumberSiklusMenu,
    ) {}

    public function hitungHariSiklus(CarbonImmutable $tanggal): int
    {
        $startStr = (string) config('nutricare.siklus_menu_tanggal_mulai', '2026-10-01');
        $start = CarbonImmutable::parse($startStr)->startOfDay();
        $diffDays = $start->diffInDays($tanggal->startOfDay(), false);
        $mod = (($diffDays % 10) + 10) % 10;

        return $mod + 1;
    }

    /**
     * Filter 10-day menu cycle by cycle day, KelasDiet, and patient allergens.
     * Sort remaining packages by proximity to energy target (without discarding on ±10%).
     *
     * @param  array<int, string>  $alergen
     */
    public function saring(
        KelasDiet $kelas,
        CarbonImmutable $tanggal,
        float $targetKkal,
        array $alergen = [],
    ): HasilPenapisan {
        $hariSiklus = $this->hitungHariSiklus($tanggal);
        $cycle = $this->sumberSiklusMenu->read();

        $normalizedAllergens = array_values(array_filter(array_map(
            static fn (string $a): string => mb_strtolower(trim($a)),
            $alergen
        ), static fn (string $a): bool => $a !== ''));

        $recommended = [];
        $eliminated = [];
        $warnings = [];

        $matchingDayAndDiet = array_values(array_filter(
            $cycle['paket'],
            static fn (array $item): bool => (int) ($item['hari'] ?? 0) === $hariSiklus
                && (string) ($item['kategori_diet'] ?? '') === $kelas->value
        ));

        foreach ($matchingDayAndDiet as $item) {
            $menuId = (int) $item['id'];
            $menuName = (string) $item['nama_paket'];
            $bahanList = array_map(
                static fn (mixed $b): string => mb_strtolower(trim((string) $b)),
                is_array($item['bahan'] ?? null) ? $item['bahan'] : []
            );

            $matchedAllergens = [];
            foreach ($normalizedAllergens as $allergen) {
                foreach ($bahanList as $bahan) {
                    if ($bahan === $allergen || str_contains($bahan, $allergen)) {
                        $matchedAllergens[] = $allergen;
                        break;
                    }
                }
            }

            if ($matchedAllergens !== []) {
                $uniqueAllergens = implode(', ', array_unique($matchedAllergens));
                $eliminated[] = [
                    'menu_id' => $menuId,
                    'menu_name' => $menuName,
                    'reason' => "Mengandung {$uniqueAllergens} (alergen pasien)",
                ];

                continue;
            }

            $energi = (float) ($item['energi_kkal'] ?? 0);
            $selisih = round(abs($targetKkal - $energi), 1);

            $recommended[] = [
                'menu_id' => $menuId,
                'menu_name' => $menuName,
                'category_diet' => (string) $item['kategori_diet'],
                'hari' => $hariSiklus,
                'komponen' => array_values(array_map('strval', is_array($item['komponen'] ?? null) ? $item['komponen'] : [])),
                'bahan' => array_values(array_map('strval', is_array($item['bahan'] ?? null) ? $item['bahan'] : [])),
                'energi_kkal' => $energi,
                'selisih_kkal' => $selisih,
            ];
        }

        usort(
            $recommended,
            static fn (array $a, array $b): int => $a['selisih_kkal'] <=> $b['selisih_kkal']
        );

        if ($matchingDayAndDiet === []) {
            $warnings[] = "Tidak ada paket menu untuk kelas diet {$kelas->value} pada siklus hari ke-{$hariSiklus}. Ahli Gizi dapat memilih atau menyesuaikan menu secara manual.";
        } elseif ($recommended === []) {
            $warnings[] = "Semua paket menu {$kelas->value} pada siklus hari ke-{$hariSiklus} mengandung alergen pasien. Ahli Gizi perlu memilih menu manual.";
        }

        return new HasilPenapisan(
            hariSiklus: $hariSiklus,
            energyTargetKkal: round($targetKkal, 0),
            recommendedMenus: $recommended,
            eliminatedMenus: $eliminated,
            warnings: $warnings,
        );
    }
}
