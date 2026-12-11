<?php

namespace App\Http\Controllers\Web;

use App\Actions\KlasifikasiDiet;
use App\Actions\SaringMenuKonstrain;
use App\Actions\SetujuiResep;
use App\Actions\SimpanRekamMedisHarian;
use App\Enums\JenisKelamin;
use App\Enums\KelasDiet;
use App\Enums\KelompokUmur;
use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use App\Models\ResepMenu;
use App\Services\Klasifikasi\KlienLayananMl;
use App\Services\Klasifikasi\MlServiceUnavailableException;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class LembarPasienController extends Controller
{
    public function show(KlienLayananMl $mlClient, ?int $pasien = null): Response
    {
        $patients = Pasien::query()
            ->with('latestRecord')
            ->orderBy('kamar')
            ->orderBy('nama')
            ->get();

        $active = $pasien !== null
            ? Pasien::query()->with('latestRecord')->findOrFail($pasien)
            : $patients->first();

        $activePayload = null;
        if ($active !== null) {
            $rec = $active->latestRecord;
            $activePayload = [
                'id' => $active->id,
                'no_rm' => $active->no_rm,
                'nama' => $active->nama,
                'usia' => $active->usia,
                'jenis_kelamin' => $active->jenis_kelamin->value,
                'kamar' => $active->kamar,
                'default_kelompok_umur' => KelompokUmur::fromUsia($active->usia)->value,
                'latest_record' => $rec !== null ? [
                    'id' => $rec->id,
                    'tanggal' => $rec->tanggal->toDateString(),
                    'kelompok_umur' => $rec->kelompok_umur->value,
                    'jenis_kelamin' => $rec->jenis_kelamin->value,
                    'diagnosa_medis' => $rec->diagnosa_medis,
                    'hasil_klasifikasi_diet' => $rec->hasil_klasifikasi_diet?->value,
                ] : null,
            ];
        }

        $dietOptions = array_map(static fn (KelasDiet $d): array => [
            'value' => $d->value,
            'tokens' => $d->visualTokens(),
        ], KelasDiet::cases());

        $patientHistory = [];
        if ($active !== null) {
            $prescriptions = ResepMenu::query()
                ->where('pasien_id', $active->id)
                ->latest('id')
                ->take(5)
                ->get()
                ->values();

            $records = RekamMedisHarian::query()
                ->where('pasien_id', $active->id)
                ->latest('tanggal')
                ->latest('id')
                ->take(5)
                ->get();

            $patientHistory = $records->map(static function (RekamMedisHarian $r, int $index) use ($prescriptions): array {
                $resep = $prescriptions->get($index);

                return [
                    'id' => $r->id,
                    'tanggal' => $r->tanggal->toDateString(),
                    'diagnosa_medis' => $r->diagnosa_medis,
                    'predicted_diet' => $r->hasil_klasifikasi_diet?->value,
                    'approved_diet' => $resep?->kategori_diet?->value,
                    'status_validasi' => $resep?->status_validasi?->value,
                ];
            })->values()->all();
        }

        return Inertia::render('LembarPasien', [
            'patients' => $patients->map(static fn (Pasien $p): array => [
                'id' => $p->id,
                'nama' => $p->nama,
                'kamar' => $p->kamar,
                'has_diet' => $p->latestRecord?->hasil_klasifikasi_diet !== null,
            ])->values(),
            'activePasien' => $activePayload,
            'patientHistory' => $patientHistory,
            'mlHealth' => $mlClient->healthCheck(),
            'dietOptions' => $dietOptions,
            'diagnosaBaku' => config('nutricare.diagnosa_baku', []),
            'today' => now()->toDateString(),
        ]);
    }

    public function saveRegister(Request $request, Pasien $pasien, SimpanRekamMedisHarian $action): RedirectResponse
    {
        $record = $this->upsertRecord($request, $pasien, $action);

        return redirect()
            ->route('lembar.pasien', ['pasien' => $pasien->id])
            ->with('status', "Register gizi (#{$record->id}) berhasil disimpan.");
    }

    public function classify(
        Request $request,
        Pasien $pasien,
        SimpanRekamMedisHarian $simpanAction,
        KlasifikasiDiet $klasifikasiAction,
        SaringMenuKonstrain $saringAction,
    ): RedirectResponse {
        $record = $this->upsertRecord($request, $pasien, $simpanAction);
        $actor = $request->user();

        try {
            $stage1 = $klasifikasiAction->execute($record, $actor instanceof Pengguna ? $actor : null);
            $stage2 = $saringAction->execute(
                pasien: $pasien,
                kelasDiet: $stage1['predicted_diet_class'],
                tanggal: CarbonImmutable::parse($record->tanggal),
                beratKg: (float) $request->input('berat_badan_kg', 58),
                tinggiCm: (float) $request->input('tinggi_badan_cm', 160),
                faktorAktivitas: (float) $request->input('faktor_aktivitas', 1.2),
                faktorStres: (float) $request->input('faktor_stres', 1.0),
                alergen: array_values(array_map('strval', (array) $request->input('alergen', []))),
            );

            return redirect()
                ->route('lembar.pasien', ['pasien' => $pasien->id])
                ->with('classificationResult', [
                    'record_id' => $record->id,
                    'predicted_diet_class' => $stage1['predicted_diet_class']->value,
                    'rule_path' => $stage1['rule_path'],
                    'processing_ms' => $stage1['processing_ms'],
                ])
                ->with('stage2Result', [
                    'bmr_kcal' => $stage2['kebutuhan_energi']->bmr,
                    'energy_target_kcal' => $stage2['penapisan']->energyTargetKkal,
                    'cycle_day' => $stage2['penapisan']->hariSiklus,
                    'recommended_menus' => $stage2['penapisan']->recommendedMenus,
                    'eliminated_menus' => $stage2['penapisan']->eliminatedMenus,
                    'warnings' => $stage2['penapisan']->warnings,
                ]);
        } catch (MlServiceUnavailableException $e) {
            return redirect()
                ->route('lembar.pasien', ['pasien' => $pasien->id])
                ->with('mlError', $e->getMessage().' Silakan pilih kelas diet secara manual dari daftar diet sah.');
        }
    }

    public function filterMenu(
        Request $request,
        Pasien $pasien,
        SaringMenuKonstrain $saringAction,
    ): RedirectResponse {
        $validated = $request->validate([
            'diet_final' => ['required', Rule::enum(KelasDiet::class)],
            'tanggal' => ['required', 'date'],
            'berat_badan_kg' => ['required', 'numeric', 'min:1', 'max:300'],
            'tinggi_badan_cm' => ['required', 'numeric', 'min:30', 'max:250'],
            'faktor_aktivitas' => ['required', 'numeric', 'min:1.0', 'max:2.5'],
            'faktor_stres' => ['required', 'numeric', 'min:0.8', 'max:2.5'],
            'alergen' => ['nullable', 'array'],
            'alergen.*' => ['string', 'max:50'],
        ]);

        $stage2 = $saringAction->execute(
            pasien: $pasien,
            kelasDiet: KelasDiet::from($validated['diet_final']),
            tanggal: CarbonImmutable::parse($validated['tanggal']),
            beratKg: (float) $validated['berat_badan_kg'],
            tinggiCm: (float) $validated['tinggi_badan_cm'],
            faktorAktivitas: (float) $validated['faktor_aktivitas'],
            faktorStres: (float) $validated['faktor_stres'],
            alergen: array_values(array_map('strval', $validated['alergen'] ?? [])),
        );

        return redirect()
            ->route('lembar.pasien', ['pasien' => $pasien->id])
            ->with('stage2Result', [
                'bmr_kcal' => $stage2['kebutuhan_energi']->bmr,
                'energy_target_kcal' => $stage2['penapisan']->energyTargetKkal,
                'cycle_day' => $stage2['penapisan']->hariSiklus,
                'recommended_menus' => $stage2['penapisan']->recommendedMenus,
                'eliminated_menus' => $stage2['penapisan']->eliminatedMenus,
                'warnings' => $stage2['penapisan']->warnings,
            ]);
    }

    public function validatePrescription(
        Request $request,
        Pasien $pasien,
        SimpanRekamMedisHarian $simpanAction,
        SetujuiResep $setujuiAction,
    ): RedirectResponse {
        $record = $this->upsertRecord($request, $pasien, $simpanAction);

        $validated = $request->validate([
            'diet_final' => ['required', Rule::enum(KelasDiet::class)],
            'menu_id' => ['required', 'integer', 'min:0'],
            'alasan_perubahan' => ['nullable', 'string', 'max:500'],
            'custom_menu_name' => ['nullable', 'string', 'max:150'],
        ]);

        $diet = KelasDiet::from($validated['diet_final']);
        $actor = $request->user();

        try {
            $saved = $setujuiAction->execute(
                record: $record,
                dietFinal: $diet,
                menuId: (int) $validated['menu_id'],
                alasanPerubahan: ($validated['alasan_perubahan'] ?? '') !== '' ? $validated['alasan_perubahan'] : null,
                customNamaMenu: (int) $validated['menu_id'] === 0 ? (($validated['custom_menu_name'] ?? '') ?: "Menu Manual {$diet->value}") : null,
                customDaftarMenu: null,
                actor: $actor instanceof Pengguna ? $actor : null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['alasan_perubahan' => $e->getMessage()]);
        }

        return redirect()
            ->route('lembar.pasien', ['pasien' => $pasien->id])
            ->with('status', 'Etiket dibuat.')
            ->with('createdEtiketId', $saved['etiket_saji']->id);
    }

    private function upsertRecord(Request $request, Pasien $pasien, SimpanRekamMedisHarian $action): RekamMedisHarian
    {
        $validated = $request->validate([
            'record_id' => ['nullable', 'integer'],
            'tanggal' => ['required', 'date'],
            'diagnosa_medis' => ['required', 'string', 'max:150'],
            'kelompok_umur' => ['required', 'string'],
            'jenis_kelamin' => ['required', Rule::enum(JenisKelamin::class)],
        ], [
            'diagnosa_medis.required' => 'Diagnosa belum dipilih. Pilih minimal satu diagnosa agar diet bisa ditentukan.',
        ]);

        $recordId = isset($validated['record_id']) ? (int) $validated['record_id'] : null;
        if ($recordId !== null && $recordId > 0) {
            $existing = RekamMedisHarian::query()->find($recordId);
            if ($existing !== null && $existing->pasien_id === $pasien->id) {
                $existing->update([
                    'tanggal' => $validated['tanggal'],
                    'diagnosa_medis' => trim($validated['diagnosa_medis']),
                    'kelompok_umur' => KelompokUmur::normalize($validated['kelompok_umur']),
                    'jenis_kelamin' => JenisKelamin::from($validated['jenis_kelamin']),
                ]);

                return $existing->refresh();
            }
        }

        $actor = $request->user();

        return $action->execute($pasien, [
            'tanggal' => $validated['tanggal'],
            'diagnosa_medis' => $validated['diagnosa_medis'],
            'kelompok_umur' => $validated['kelompok_umur'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
        ], $actor instanceof Pengguna ? $actor : null);
    }
}
