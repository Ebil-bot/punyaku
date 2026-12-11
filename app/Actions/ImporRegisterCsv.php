<?php

namespace App\Actions;

use App\Enums\JenisKelamin;
use App\Enums\KelompokUmur;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use App\Services\Audit\CatatAudit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ImporRegisterCsv
{
    public function __construct(
        private readonly CatatAudit $audit,
    ) {}

    /**
     * @return array{imported_count: int, rejected_count: int, rejected_rows: array<int, array{baris: int, alasan: string}>}
     */
    public function execute(string $filePath, ?Pengguna $actor = null, string $auditAction = 'import_patients_csv'): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('Berkas CSV tidak dapat dibaca.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);
            throw new InvalidArgumentException('Header CSV kosong.');
        }

        $cols = array_map(static fn ($h): string => mb_strtolower(trim((string) $h)), $header);
        $imported = 0;
        $errors = [];
        $line = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if (count($row) !== count($cols)) {
                $errors[] = ['baris' => $line, 'alasan' => 'Jumlah kolom tidak sesuai header.'];

                continue;
            }

            $assoc = array_combine($cols, $row);
            $noRm = trim((string) ($assoc['no_rm'] ?? ''));
            $nama = trim((string) ($assoc['nama'] ?? ''));
            $usia = (int) ($assoc['usia'] ?? -1);
            $jk = strtoupper(trim((string) ($assoc['jenis_kelamin'] ?? '')));
            $kamar = trim((string) ($assoc['kamar'] ?? 'Bangsal Umum'));
            $diagnosa = trim((string) ($assoc['diagnosa_medis'] ?? ''));
            $tanggal = trim((string) ($assoc['tanggal'] ?? now()->toDateString()));

            if ($noRm === '' || $nama === '' || $usia < 0 || ! in_array($jk, ['L', 'P'], true) || $diagnosa === '') {
                $errors[] = [
                    'baris' => $line,
                    'alasan' => 'Kolom wajib (no_rm, nama, usia, jenis_kelamin, diagnosa_medis) tidak lengkap.',
                ];

                continue;
            }

            DB::transaction(static function () use ($noRm, $nama, $usia, $jk, $kamar, $diagnosa, $tanggal): void {
                $pasien = Pasien::query()->updateOrCreate(
                    ['no_rm' => $noRm],
                    [
                        'nama' => $nama,
                        'usia' => $usia,
                        'jenis_kelamin' => JenisKelamin::from($jk),
                        'kamar' => $kamar,
                    ]
                );

                RekamMedisHarian::query()->create([
                    'pasien_id' => $pasien->id,
                    'tanggal' => $tanggal,
                    'diagnosa_medis' => $diagnosa,
                    'kelompok_umur' => KelompokUmur::fromUsia($usia),
                    'jenis_kelamin' => JenisKelamin::from($jk),
                ]);
            });
            $imported++;
        }

        fclose($handle);

        $this->audit->log($actor, $auditAction, 'pasien', null, [
            'imported' => $imported,
            'rejected' => count($errors),
        ]);

        return [
            'imported_count' => $imported,
            'rejected_count' => count($errors),
            'rejected_rows' => $errors,
        ];
    }
}
