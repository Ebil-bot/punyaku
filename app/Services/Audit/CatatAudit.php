<?php

namespace App\Services\Audit;

use App\Models\Pengguna;
use Illuminate\Support\Facades\Log;

class CatatAudit
{
    /**
     * Write an audit entry without any raw clinical data.
     *
     * @param  array<string, mixed>  $meta
     */
    public function log(
        ?Pengguna $actor,
        string $action,
        string $targetType,
        int|string|null $targetId = null,
        array $meta = [],
    ): void {
        $entry = [
            'ts' => now()->utc()->toIso8601String(),
            'actor_id' => $actor?->id,
            'role' => $actor?->role->value,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'meta' => $meta,
        ];

        Log::channel('audit')->info((string) json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Resolve the last print timestamp for a given etiket_id from daily audit logs.
     */
    public function lastPrintedAt(int $etiketId): ?string
    {
        $logFiles = glob(storage_path('logs/audit-*.log')) ?: [];
        rsort($logFiles);

        foreach ($logFiles as $file) {
            $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines === false) {
                continue;
            }
            for ($i = count($lines) - 1; $i >= 0; $i--) {
                $line = $lines[$i];
                $jsonStart = strpos($line, '{');
                if ($jsonStart === false) {
                    continue;
                }
                $decoded = json_decode(substr($line, $jsonStart), true);
                if (! is_array($decoded)) {
                    continue;
                }
                if (($decoded['action'] ?? null) === 'print_etiket'
                    && ($decoded['target_type'] ?? null) === 'etiket_saji'
                    && (int) ($decoded['target_id'] ?? 0) === $etiketId) {
                    return isset($decoded['ts']) ? (string) $decoded['ts'] : null;
                }
            }
        }

        return null;
    }
}
