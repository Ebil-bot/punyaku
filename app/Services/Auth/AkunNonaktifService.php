<?php

namespace App\Services\Auth;

class AkunNonaktifService
{
    private function path(): string
    {
        return (string) config('nutricare.akun_nonaktif_path', storage_path('app/akun_nonaktif.json'));
    }

    /**
     * @return array<int, int>
     */
    public function disabledUserIds(): array
    {
        $path = $this->path();
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || ! isset($decoded['disabled_user_ids']) || ! is_array($decoded['disabled_user_ids'])) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $decoded['disabled_user_ids'])));
    }

    public function isDisabled(int $userId): bool
    {
        return in_array($userId, $this->disabledUserIds(), true);
    }

    public function setDisabled(int $userId, bool $disabled): void
    {
        $ids = $this->disabledUserIds();
        if ($disabled && ! in_array($userId, $ids, true)) {
            $ids[] = $userId;
        } elseif (! $disabled) {
            $ids = array_values(array_filter($ids, static fn (int $id): bool => $id !== $userId));
        }

        sort($ids);
        $path = $this->path();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            $path,
            (string) json_encode([
                'disabled_user_ids' => $ids,
                'updated_at' => now()->utc()->toIso8601String(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
