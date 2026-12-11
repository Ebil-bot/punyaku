<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\KlasifikasiDiet;
use App\Actions\SaringMenuKonstrain;
use App\Actions\SetujuiResep;
use App\Enums\KelasDiet;
use App\Http\Controllers\Controller;
use App\Http\Requests\GeneratePrescriptionRequest;
use App\Http\Requests\ValidatePrescriptionRequest;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use App\Support\ApiError;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class PrescriptionController extends Controller
{
    public function generate(
        GeneratePrescriptionRequest $request,
        int $record_id,
        KlasifikasiDiet $klasifikasiAction,
        SaringMenuKonstrain $saringAction,
    ): JsonResponse {
        $record = RekamMedisHarian::query()->with('pasien')->findOrFail($record_id);
        $validated = $request->validated();

        $start = hrtime(true);
        $actor = $request->user();

        $stage1 = $klasifikasiAction->execute($record, $actor instanceof Pengguna ? $actor : null);

        $stage2 = $saringAction->execute(
            pasien: $record->pasien,
            kelasDiet: $stage1['predicted_diet_class'],
            tanggal: CarbonImmutable::parse($record->tanggal),
            beratKg: (float) ($validated['berat_badan_kg'] ?? 58.0),
            tinggiCm: (float) ($validated['tinggi_badan_cm'] ?? 160.0),
            faktorAktivitas: (float) ($validated['faktor_aktivitas'] ?? 1.2),
            faktorStres: (float) ($validated['faktor_stres'] ?? 1.0),
            alergen: array_values(array_map('strval', $validated['alergen'] ?? [])),
        );

        $totalMs = (int) round((hrtime(true) - $start) / 1_000_000);

        return response()->json([
            'record_id' => $record->id,
            'processing_ms' => $totalMs,
            'stage_1_classification' => [
                'predicted_diet_class' => $stage1['predicted_diet_class']->value,
                'rule_path' => $stage1['rule_path'],
                'model_version' => $stage1['model_version'],
            ],
            'stage_2_constraint_filter' => [
                'cycle_day' => $stage2['penapisan']->hariSiklus,
                'bmr_kcal' => $stage2['kebutuhan_energi']->bmr,
                'energy_target_kcal' => $stage2['penapisan']->energyTargetKkal,
                'recommended_menus' => $stage2['penapisan']->recommendedMenus,
                'eliminated_menus' => $stage2['penapisan']->eliminatedMenus,
                'warnings' => $stage2['penapisan']->warnings,
            ],
        ]);
    }

    public function validatePrescription(
        ValidatePrescriptionRequest $request,
        int $record_id,
        SetujuiResep $setujuiResep,
    ): JsonResponse {
        $record = RekamMedisHarian::query()->with('pasien')->findOrFail($record_id);
        $validated = $request->validated();

        $dietFinal = KelasDiet::from($validated['diet_final']);
        $actor = $request->user();

        try {
            $result = $setujuiResep->execute(
                record: $record,
                dietFinal: $dietFinal,
                menuId: (int) $validated['menu_id'],
                alasanPerubahan: $validated['alasan_perubahan'] ?? null,
                customNamaMenu: $validated['nama_menu'] ?? null,
                customDaftarMenu: $validated['daftar_menu'] ?? null,
                actor: $actor instanceof Pengguna ? $actor : null,
            );
        } catch (InvalidArgumentException $e) {
            return ApiError::response('validation_failed', $e->getMessage(), 422, [
                'alasan_perubahan' => [$e->getMessage()],
            ]);
        }

        return response()->json([
            'resep_menu_id' => $result['resep_menu']->id,
            'etiket_id' => $result['etiket_saji']->id,
            'status_validasi' => $result['resep_menu']->status_validasi->value,
            'status_cetak' => $result['etiket_saji']->status_cetak->value,
        ], 201);
    }
}
