<?php

namespace App\Http\Controllers\Web;

use App\Enums\KelasDiet;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlindTestRequest;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Services\Evaluasi\SumberEvaluasi;
use App\Services\Klasifikasi\KlienLayananMl;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EvaluasiController extends Controller
{
    public function index(SumberEvaluasi $sumber, KlienLayananMl $mlClient): Response
    {
        return Inertia::render('LaporanEvaluasi', [
            'summary' => $sumber->summary(),
            'dietOptions' => KelasDiet::values(),
            'mlHealth' => $mlClient->healthCheck(),
        ]);
    }

    public function storeBlindTest(
        StoreBlindTestRequest $request,
        SumberEvaluasi $sumber,
        CatatAudit $audit,
    ): RedirectResponse {
        $validated = $request->validated();
        $entry = $sumber->appendBlindTest(
            sampleId: $validated['sample_id'],
            systemDiet: $validated['system_diet'],
            expertDiet: $validated['expert_diet'],
            note: ($validated['note'] ?? '') !== '' ? $validated['note'] : null,
        );

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'record_blind_test_ui', 'evaluasi', $validated['sample_id'], [
            'agreed' => $entry['agreed'],
        ]);

        return back()->with('status', 'Sampel blind test berhasil dicatat.');
    }
}
