<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ImporRegisterCsv;
use App\Actions\SimpanRekamMedisHarian;
use App\Enums\KelompokUmur;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\StoreRecordRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use App\Services\Audit\CatatAudit;
use App\Support\ApiError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PatientController extends Controller
{
    public function index(): JsonResponse
    {
        $patients = Pasien::query()->orderBy('id')->get()->map(static fn (Pasien $p): array => [
            'id' => $p->id,
            'no_rm' => $p->no_rm,
            'nama' => $p->nama,
            'usia' => $p->usia,
            'jenis_kelamin' => $p->jenis_kelamin->value,
            'kamar' => $p->kamar,
        ]);

        return response()->json($patients);
    }

    public function store(StorePatientRequest $request, CatatAudit $audit): JsonResponse
    {
        $pasien = Pasien::query()->create($request->validated());
        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'create_patient', 'pasien', $pasien->id);

        return response()->json([
            'id' => $pasien->id,
            'no_rm' => $pasien->no_rm,
            'nama' => $pasien->nama,
            'usia' => $pasien->usia,
            'jenis_kelamin' => $pasien->jenis_kelamin->value,
            'kamar' => $pasien->kamar,
        ], 201);
    }

    public function show(Pasien $patient): JsonResponse
    {
        return response()->json([
            'id' => $patient->id,
            'no_rm' => $patient->no_rm,
            'nama' => $patient->nama,
            'usia' => $patient->usia,
            'jenis_kelamin' => $patient->jenis_kelamin->value,
            'kamar' => $patient->kamar,
        ]);
    }

    public function update(UpdatePatientRequest $request, Pasien $patient, CatatAudit $audit): JsonResponse
    {
        $patient->update($request->validated());
        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'update_patient', 'pasien', $patient->id);

        return response()->json([
            'id' => $patient->id,
            'no_rm' => $patient->no_rm,
            'nama' => $patient->nama,
            'usia' => $patient->usia,
            'jenis_kelamin' => $patient->jenis_kelamin->value,
            'kamar' => $patient->kamar,
        ]);
    }

    public function records(Pasien $patient): JsonResponse
    {
        $records = $patient->rekamMedisHarian()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (RekamMedisHarian $r): array => [
                'id' => $r->id,
                'pasien_id' => $r->pasien_id,
                'tanggal' => $r->tanggal->toDateString(),
                'diagnosa_medis' => $r->diagnosa_medis,
                'kelompok_umur' => $r->kelompok_umur->value,
                'jenis_kelamin' => $r->jenis_kelamin->value,
                'hasil_klasifikasi_diet' => $r->hasil_klasifikasi_diet?->value,
                'created_at' => $r->created_at->toIso8601String(),
            ]);

        return response()->json($records);
    }

    public function storeRecord(
        StoreRecordRequest $request,
        Pasien $patient,
        SimpanRekamMedisHarian $action,
    ): JsonResponse {
        $validated = $request->validated();

        if (isset($validated['kelompok_umur']) && trim((string) $validated['kelompok_umur']) !== '') {
            try {
                KelompokUmur::normalize((string) $validated['kelompok_umur']);
            } catch (\ValueError) {
                return ApiError::response('validation_failed', 'Kelompok umur tidak valid.', 422, [
                    'kelompok_umur' => ['Pilih salah satu: <35, 35–55, atau >55.'],
                ]);
            }
        }

        $actor = $request->user();
        $record = $action->execute($patient, $validated, $actor instanceof Pengguna ? $actor : null);

        return response()->json([
            'record_id' => $record->id,
            'status' => 'success',
            'message' => 'Data register gizi berhasil disimpan',
        ], 201);
    }

    public function import(Request $request, ImporRegisterCsv $imporAction): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $actor = $request->user();
        try {
            $summary = $imporAction->execute(
                $request->file('file')->getRealPath(),
                $actor instanceof Pengguna ? $actor : null,
                'import_patients_csv',
            );
        } catch (InvalidArgumentException $e) {
            return ApiError::response('validation_failed', $e->getMessage(), 422);
        }

        return response()->json($summary);
    }
}
