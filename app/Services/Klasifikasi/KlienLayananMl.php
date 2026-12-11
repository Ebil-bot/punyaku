<?php

namespace App\Services\Klasifikasi;

use App\Enums\JenisKelamin;
use App\Enums\KelasDiet;
use App\Enums\KelompokUmur;
use Illuminate\Support\Facades\Http;
use Throwable;

class KlienLayananMl
{
    /**
     * @return array{predicted_diet_class: KelasDiet, rule_path: array<int, string>, model_version: string}
     */
    public function predict(KelompokUmur $kelompokUmur, JenisKelamin $jenisKelamin, string $diagnosaMedis): array
    {
        $url = rtrim((string) config('nutricare.ml_service_url'), '/').'/predict';
        $token = (string) config('nutricare.ml_service_token');
        $timeoutSeconds = max(0.1, ((int) config('nutricare.ml_timeout_ms', 1000)) / 1000);

        try {
            $response = Http::timeout($timeoutSeconds)
                ->withHeaders(['X-Internal-Token' => $token])
                ->acceptJson()
                ->post($url, [
                    'kelompok_umur' => $kelompokUmur->value,
                    'jenis_kelamin' => $jenisKelamin->value,
                    'diagnosa_medis' => $diagnosaMedis,
                ]);
        } catch (Throwable $e) {
            throw new MlServiceUnavailableException('Layanan klasifikasi C4.5 tidak dapat dijangkau: '.$e->getMessage(), 503, $e);
        }

        if ($response->failed()) {
            throw new MlServiceUnavailableException('Layanan klasifikasi C4.5 mengembalikan galat HTTP '.$response->status(), 503);
        }

        $data = $response->json();
        if (! is_array($data) || ! isset($data['predicted_diet_class'])) {
            throw new MlServiceUnavailableException('Respons layanan klasifikasi C4.5 tidak sesuai format.', 503);
        }

        $diet = KelasDiet::tryFrom((string) $data['predicted_diet_class']);
        if ($diet === null) {
            throw new MlServiceUnavailableException('Kelas diet dari layanan ML berada di luar daftar sah.', 503);
        }

        $rulePath = is_array($data['rule_path'] ?? null)
            ? array_values(array_map('strval', $data['rule_path']))
            : [];

        return [
            'predicted_diet_class' => $diet,
            'rule_path' => $rulePath,
            'model_version' => (string) ($data['model_version'] ?? 'unknown'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function evaluate(int $folds = 5, int $seed = 42): array
    {
        $url = rtrim((string) config('nutricare.ml_service_url'), '/').'/evaluate';
        $token = (string) config('nutricare.ml_service_token');

        try {
            $response = Http::timeout(10)
                ->withHeaders(['X-Internal-Token' => $token])
                ->acceptJson()
                ->post($url, ['folds' => $folds, 'seed' => $seed]);
        } catch (Throwable $e) {
            throw new MlServiceUnavailableException('Layanan evaluasi ML tidak tersedia: '.$e->getMessage(), 503, $e);
        }

        if ($response->failed() || ! is_array($response->json())) {
            throw new MlServiceUnavailableException('Layanan evaluasi ML mengembalikan galat.', 503);
        }

        return $response->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function modelInfo(): array
    {
        $url = rtrim((string) config('nutricare.ml_service_url'), '/').'/model';
        $token = (string) config('nutricare.ml_service_token');

        try {
            $response = Http::timeout(2)
                ->withHeaders(['X-Internal-Token' => $token])
                ->acceptJson()
                ->get($url);
        } catch (Throwable $e) {
            throw new MlServiceUnavailableException('Layanan ML tidak tersedia: '.$e->getMessage(), 503, $e);
        }

        if ($response->failed() || ! is_array($response->json())) {
            throw new MlServiceUnavailableException('Info model ML gagal diambil.', 503);
        }

        return $response->json();
    }

    /**
     * @return array{online: bool, latency_ms: int|null, detail: string}
     */
    public function healthCheck(): array
    {
        $url = rtrim((string) config('nutricare.ml_service_url'), '/').'/health';
        $startedAt = microtime(true);

        try {
            $response = Http::timeout(0.4)->acceptJson()->get($url);
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($response->successful()) {
                return [
                    'online' => true,
                    'latency_ms' => $latencyMs,
                    'detail' => 'Layanan C4.5 aktif',
                ];
            }

            return [
                'online' => false,
                'latency_ms' => $latencyMs,
                'detail' => 'HTTP '.$response->status(),
            ];
        } catch (Throwable) {
            return [
                'online' => false,
                'latency_ms' => null,
                'detail' => 'Tidak dapat dijangkau',
            ];
        }
    }
}
