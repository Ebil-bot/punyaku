<?php

namespace App\Services\Auth;

use App\Models\Pengguna;
use Illuminate\Support\Str;

class TokenApiService
{
    private function path(): string
    {
        return (string) config('nutricare.api_tokens_path', storage_path('app/api_tokens.json'));
    }

    public function issueToken(Pengguna $user): string
    {
        $tokens = $this->readAll();
        $tokenId = (string) (count($tokens) + 1);
        foreach ($tokens as $entry) {
            if ((int) ($entry['id'] ?? 0) >= (int) $tokenId) {
                $tokenId = (string) ((int) $entry['id'] + 1);
            }
        }

        $plainSecret = Str::random(40);
        $tokens[] = [
            'id' => (int) $tokenId,
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainSecret),
            'created_at' => now()->utc()->toIso8601String(),
        ];

        $this->writeAll($tokens);

        return "{$tokenId}|{$plainSecret}";
    }

    public function resolveUser(string $bearerToken): ?Pengguna
    {
        if (! str_contains($bearerToken, '|')) {
            return null;
        }

        [$rawId, $plainSecret] = explode('|', $bearerToken, 2);
        $tokenId = (int) $rawId;
        $hash = hash('sha256', $plainSecret);

        foreach ($this->readAll() as $entry) {
            if ((int) ($entry['id'] ?? 0) === $tokenId
                && hash_equals((string) ($entry['token_hash'] ?? ''), $hash)) {
                return Pengguna::query()->find((int) $entry['user_id']);
            }
        }

        return null;
    }

    public function revokeToken(string $bearerToken): void
    {
        if (! str_contains($bearerToken, '|')) {
            return;
        }
        [$rawId, $plainSecret] = explode('|', $bearerToken, 2);
        $tokenId = (int) $rawId;
        $hash = hash('sha256', $plainSecret);

        $filtered = array_values(array_filter(
            $this->readAll(),
            static fn (array $entry): bool => ! (
                (int) ($entry['id'] ?? 0) === $tokenId
                && hash_equals((string) ($entry['token_hash'] ?? ''), $hash)
            )
        ));

        $this->writeAll($filtered);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readAll(): array
    {
        $path = $this->path();
        if (! is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $tokens
     */
    private function writeAll(array $tokens): void
    {
        $path = $this->path();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($path, (string) json_encode($tokens, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
