<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CetakEtiket;
use App\Enums\StatusCetak;
use App\Http\Controllers\Controller;
use App\Models\EtiketSaji;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Support\ApiError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class EtiquetteController extends Controller
{
    public function index(Request $request, CatatAudit $audit): JsonResponse
    {
        $status = $request->query('status');
        $tanggal = $request->query('tanggal');

        $query = EtiketSaji::query()->with('pasien')->orderBy('nomor_kamar')->orderBy('id');
        if (is_string($status) && $status !== '') {
            $parsedStatus = StatusCetak::tryFrom($status);
            if ($parsedStatus === null) {
                return ApiError::response('validation_failed', 'Status cetak tidak valid.', 422);
            }
            $query->where('status_cetak', $parsedStatus->value);
        }
        if (is_string($tanggal) && $tanggal !== '') {
            $query->whereDate('created_at', $tanggal);
        }

        $items = $query->get()->map(fn (EtiketSaji $e): array => $this->formatEtiket($e, $audit));

        return response()->json($items);
    }

    public function showByPatient(Request $request, int $patient_id, CatatAudit $audit): JsonResponse
    {
        $pasien = Pasien::query()->findOrFail($patient_id);

        if ($request->boolean('all')) {
            $list = EtiketSaji::query()
                ->with('pasien')
                ->where('pasien_id', $pasien->id)
                ->orderByDesc('id')
                ->get()
                ->map(fn (EtiketSaji $e): array => $this->formatEtiket($e, $audit));

            return response()->json($list);
        }

        $latest = EtiketSaji::query()
            ->with('pasien')
            ->where('pasien_id', $pasien->id)
            ->latest('id')
            ->first();

        if ($latest === null) {
            return ApiError::response('not_found', 'Etiket saji untuk pasien belum tersedia.', 404);
        }

        return response()->json($this->formatEtiket($latest, $audit));
    }

    public function print(Request $request, int $etiket_id, CetakEtiket $action, CatatAudit $audit): JsonResponse
    {
        $etiket = EtiketSaji::query()->with('pasien')->findOrFail($etiket_id);
        $actor = $request->user();

        try {
            $printed = $action->execute($etiket, $actor instanceof Pengguna ? $actor : null);
        } catch (InvalidArgumentException $e) {
            return ApiError::response('validation_failed', $e->getMessage(), 422);
        }

        return response()->json($this->formatEtiket($printed->load('pasien'), $audit));
    }

    public function printAll(Request $request, CetakEtiket $action): JsonResponse
    {
        $tanggal = $request->input('tanggal');
        $actor = $request->user();
        $ids = $action->executeAll(
            is_string($tanggal) ? $tanggal : null,
            $actor instanceof Pengguna ? $actor : null,
        );

        return response()->json([
            'printed_count' => count($ids),
            'etiket_ids' => $ids,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatEtiket(EtiketSaji $e, CatatAudit $audit): array
    {
        $printedAt = $e->status_cetak === StatusCetak::Printed ? $audit->lastPrintedAt($e->id) : null;

        return [
            'etiket_id' => $e->id,
            'pasien_id' => $e->pasien_id,
            'resep_menu_id' => $e->resep_menu_id,
            'no_rm' => $e->pasien->no_rm,
            'nama' => $e->pasien->nama,
            'nomor_kamar' => $e->nomor_kamar,
            'jenis_diet' => $e->jenis_diet->value,
            'daftar_menu' => $e->daftar_menu,
            'status_cetak' => $e->status_cetak->value,
            'printed_at' => $printedAt,
        ];
    }
}
