<?php

namespace App\Http\Controllers\Web;

use App\Actions\ImporRegisterCsv;
use App\Enums\StatusCetak;
use App\Enums\StatusValidasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Models\EtiketSaji;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\ResepMenu;
use App\Services\Audit\CatatAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AntreanController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', 'all'));
        if (! in_array($status, ['all', 'unclassified', 'waiting', 'approved', 'printed'], true)) {
            $status = 'all';
        }

        ['rows' => $allRows, 'waitingValidationCount' => $waitingValidationCount] = $this->buildQueueRows($search);

        $rows = $status === 'all'
            ? $allRows
            : $allRows->filter(static fn (array $r): bool => $r['status_code'] === $status)->values();

        $readyEtiketCount = EtiketSaji::query()->where('status_cetak', StatusCetak::Ready->value)->count();

        return Inertia::render('AntreanPasien', [
            'rows' => $rows,
            'search' => $search,
            'statusFilter' => $status,
            'waitingValidationCount' => $waitingValidationCount,
            'readyEtiketCount' => $readyEtiketCount,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        ['rows' => $rows] = $this->buildQueueRows($search);
        $filename = 'rekap-antrean-gizi-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(static function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, ['No RM', 'Nama Pasien', 'Usia', 'Jenis Kelamin', 'Kamar', 'Diagnosa Medis', 'Status']);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['no_rm'],
                    $row['nama'],
                    $row['usia'],
                    $row['jenis_kelamin'],
                    $row['kamar'],
                    $row['diagnosa_medis'] ?? '',
                    $row['status_code'],
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function templateCsv(): StreamedResponse
    {
        return response()->streamDownload(static function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, ['no_rm', 'nama', 'usia', 'jenis_kelamin', 'kamar', 'diagnosa_medis', 'alergi', 'pantangan']);
            fputcsv($handle, ['RM-2026-101', 'Contoh Pasien', '52', 'P', 'Melati 1', 'Diabetes Melitus Tipe 2', 'Kacang', 'Gula murni']);
            fclose($handle);
        }, 'template-impor-register-gizi.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, waitingValidationCount: int}
     */
    private function buildQueueRows(string $search): array
    {
        $patients = Pasien::query()
            ->with(['latestRecord', 'latestEtiket', 'resepMenu' => static fn ($q) => $q->latest('id')])
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(static function ($inner) use ($term): void {
                    $inner->where('nama', 'like', $term)
                        ->orWhere('no_rm', 'like', $term)
                        ->orWhere('kamar', 'like', $term);
                });
            })
            ->orderBy('kamar')
            ->orderBy('nama')
            ->get();

        $waitingValidationCount = 0;
        $rows = $patients->map(function (Pasien $p) use (&$waitingValidationCount): array {
            $record = $p->latestRecord;
            /** @var ResepMenu|null $resep */
            $resep = $p->resepMenu->first();
            $etiket = $p->latestEtiket;

            if ($etiket !== null && $etiket->status_cetak === StatusCetak::Printed) {
                $statusCode = 'printed';
                $statusLabel = '▣ Tercetak';
            } elseif ($resep !== null && $resep->status_validasi === StatusValidasi::Approved) {
                $statusCode = 'approved';
                $statusLabel = '✓ Disetujui';
            } elseif ($record !== null && $record->hasil_klasifikasi_diet !== null) {
                $statusCode = 'waiting';
                $statusLabel = '◐ Menunggu validasi';
                $waitingValidationCount++;
            } else {
                $statusCode = 'unclassified';
                $statusLabel = '○ Belum diklasifikasi';
            }

            return [
                'id' => $p->id,
                'no_rm' => $p->no_rm,
                'nama' => $p->nama,
                'usia' => $p->usia,
                'jenis_kelamin' => $p->jenis_kelamin->value,
                'kamar' => $p->kamar,
                'diagnosa_medis' => $record?->diagnosa_medis,
                'status_code' => $statusCode,
                'status_label' => $statusLabel,
            ];
        })->values();

        return [
            'rows' => $rows,
            'waitingValidationCount' => $waitingValidationCount,
        ];
    }

    public function storePatient(StorePatientRequest $request, CatatAudit $audit): RedirectResponse
    {
        $pasien = Pasien::query()->create($request->validated());
        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'create_patient_ui', 'pasien', $pasien->id);

        return back()->with('status', 'Data pasien berhasil disimpan.');
    }

    public function updatePatient(UpdatePatientRequest $request, Pasien $patient, CatatAudit $audit): RedirectResponse
    {
        $patient->update($request->validated());
        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'update_patient_ui', 'pasien', $patient->id);

        return back()->with('status', 'Data pasien berhasil diperbarui.');
    }

    public function importCsv(Request $request, ImporRegisterCsv $imporAction): RedirectResponse
    {
        $request->validate([
            'csvFile' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $actor = $request->user();
        try {
            $summary = $imporAction->execute(
                $request->file('csvFile')->getRealPath(),
                $actor instanceof Pengguna ? $actor : null,
                'import_csv_ui',
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['csvFile' => $e->getMessage()]);
        }

        return back()->with('importSummary', $summary);
    }
}
