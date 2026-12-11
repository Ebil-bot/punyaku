<?php

namespace App\Services\Evaluasi;

class SumberEvaluasi
{
    private function dir(): string
    {
        return (string) config('nutricare.evaluasi_dir', storage_path('app/evaluasi'));
    }

    /**
     * @return array<string, mixed>
     */
    public function readCvSummary(): array
    {
        $path = $this->dir().'/cv_summary.json';
        if (! is_file($path)) {
            $fallback = base_path('data/cv_summary.json');
            if (is_file($fallback)) {
                $this->ensureDir();
                copy($fallback, $path);
            } else {
                return [
                    'baseline_note' => 'Hasil latih awal cross-validation 5-fold dan 10-fold adalah 98,3% (hasil latih awal, bukan akurasi final sistem).',
                    'cv_5_fold' => null,
                    'cv_10_fold' => null,
                ];
            }
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $cvResult
     * @return array<string, mixed>
     */
    public function saveCvFoldResult(int $folds, array $cvResult): array
    {
        $summary = $this->readCvSummary();
        $key = $folds === 10 ? 'cv_10_fold' : 'cv_5_fold';
        $summary[$key] = $cvResult;
        $summary['baseline_note'] = 'Hasil latih awal cross-validation 5-fold dan 10-fold adalah 98,3% (hasil latih awal, bukan akurasi final sistem).';

        $this->ensureDir();
        file_put_contents(
            $this->dir().'/cv_summary.json',
            (string) json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        return $summary;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function readBlindTests(): array
    {
        $path = $this->dir().'/blind_test.json';
        if (! is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function appendBlindTest(
        string $sampleId,
        string $systemDiet,
        string $expertDiet,
        ?string $note = null,
    ): array {
        $items = $this->readBlindTests();
        $entry = [
            'sample_id' => $sampleId,
            'system_diet' => $systemDiet,
            'expert_diet' => $expertDiet,
            'agreed' => $systemDiet === $expertDiet,
            'note' => $note,
            'evaluated_at' => now()->utc()->toIso8601String(),
        ];
        $items[] = $entry;

        $this->ensureDir();
        file_put_contents(
            $this->dir().'/blind_test.json',
            (string) json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        return $entry;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function readBlackboxRekap(): array
    {
        $path = $this->dir().'/blackbox_rekap.json';
        if (! is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $cv = $this->readCvSummary();
        $blindTests = $this->readBlindTests();
        $agreedCount = count(array_filter($blindTests, static fn (array $b): bool => (bool) ($b['agreed'] ?? false)));
        $totalBlind = count($blindTests);

        return [
            'baseline_note' => $cv['baseline_note'] ?? 'Hasil latih awal cross-validation 5-fold dan 10-fold adalah 98,3% (hasil latih awal, bukan akurasi final sistem).',
            'model_version' => $cv['model_version'] ?? null,
            'cv_5_fold' => $cv['cv_5_fold'] ?? null,
            'cv_10_fold' => $cv['cv_10_fold'] ?? null,
            'exported_rules' => $cv['exported_rules'] ?? [],
            'blind_test' => [
                'total' => $totalBlind,
                'agreed' => $agreedCount,
                'agreement_percent' => $totalBlind > 0 ? round(($agreedCount / $totalBlind) * 100, 2) : null,
                'samples' => $blindTests,
            ],
            'blackbox_rekap' => $this->readBlackboxRekap(),
        ];
    }

    private function ensureDir(): void
    {
        $dir = $this->dir();
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}
