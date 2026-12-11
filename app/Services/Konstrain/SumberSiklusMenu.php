<?php

namespace App\Services\Konstrain;

use App\Enums\KelasDiet;

class SumberSiklusMenu
{
    public function path(): string
    {
        return (string) config('nutricare.siklus_menu_path', storage_path('app/siklus_menu.json'));
    }

    /**
     * @return array{versi: string, paket: array<int, array<string, mixed>>}
     */
    public function read(): array
    {
        $path = $this->path();
        if (! is_file($path)) {
            $fallback = base_path('data/siklus_menu_10_hari.json');
            if (is_file($fallback)) {
                $dir = dirname($path);
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                copy($fallback, $path);
            } else {
                return ['versi' => 'kosong', 'paket' => []];
            }
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded)) {
            throw new MenuCycleInvalidException('Berkas siklus menu aktif tidak valid JSON.');
        }

        return [
            'versi' => (string) ($decoded['versi'] ?? '1.0'),
            'paket' => is_array($decoded['paket'] ?? null) ? array_values($decoded['paket']) : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    public function validateStructure(array $data): array
    {
        $errors = [];
        if (! isset($data['versi']) || ! is_string($data['versi']) || trim($data['versi']) === '') {
            $errors[] = 'Field "versi" wajib berupa teks tidak kosong.';
        }
        if (! isset($data['paket']) || ! is_array($data['paket']) || count($data['paket']) === 0) {
            $errors[] = 'Field "paket" wajib berupa array tidak kosong.';

            return $errors;
        }

        $seenIds = [];
        foreach ($data['paket'] as $idx => $item) {
            $row = $idx + 1;
            if (! is_array($item)) {
                $errors[] = "Paket #{$row} harus berupa objek.";

                continue;
            }
            if (! isset($item['id']) || ! is_int($item['id']) || $item['id'] <= 0) {
                $errors[] = "Paket #{$row}: 'id' harus bilangan bulat positif.";
            } elseif (in_array($item['id'], $seenIds, true)) {
                $errors[] = "Paket #{$row}: 'id' {$item['id']} duplikat.";
            } else {
                $seenIds[] = $item['id'];
            }

            $hari = $item['hari'] ?? null;
            if (! is_int($hari) || $hari < 1 || $hari > 10) {
                $errors[] = "Paket #{$row}: 'hari' harus antara 1 dan 10.";
            }

            $diet = isset($item['kategori_diet']) ? KelasDiet::tryFrom((string) $item['kategori_diet']) : null;
            if ($diet === null) {
                $errors[] = "Paket #{$row}: 'kategori_diet' harus berasal dari daftar KelasDiet sah.";
            }

            if (! isset($item['nama_paket']) || ! is_string($item['nama_paket']) || trim($item['nama_paket']) === '') {
                $errors[] = "Paket #{$row}: 'nama_paket' wajib diisi.";
            }

            if (! isset($item['komponen']) || ! is_array($item['komponen']) || count($item['komponen']) === 0) {
                $errors[] = "Paket #{$row}: 'komponen' wajib berupa daftar minimal 1 item.";
            }

            if (! isset($item['bahan']) || ! is_array($item['bahan'])) {
                $errors[] = "Paket #{$row}: 'bahan' wajib berupa array.";
            }

            if (! isset($item['energi_kkal']) || (! is_int($item['energi_kkal']) && ! is_float($item['energi_kkal'])) || $item['energi_kkal'] <= 0) {
                $errors[] = "Paket #{$row}: 'energi_kkal' harus angka > 0.";
            }
        }

        return $errors;
    }

    /**
     * Validate and atomically replace active menu cycle JSON.
     *
     * @return array{versi: string, paket: array<int, array<string, mixed>>}
     */
    public function replaceFromJsonString(string $rawJson): array
    {
        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            throw new MenuCycleInvalidException('Berkas bukan JSON yang valid.', ['Format JSON tidak valid.']);
        }

        $errors = $this->validateStructure($decoded);
        if ($errors !== []) {
            throw new MenuCycleInvalidException('Struktur berkas siklus menu tidak valid.', $errors);
        }

        $path = $this->path();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($path, (string) json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return [
            'versi' => (string) $decoded['versi'],
            'paket' => array_values($decoded['paket']),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $menuId): ?array
    {
        $cycle = $this->read();
        foreach ($cycle['paket'] as $item) {
            if ((int) ($item['id'] ?? 0) === $menuId) {
                return $item;
            }
        }

        return null;
    }
}
