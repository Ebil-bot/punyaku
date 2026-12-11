<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlindTestRequest;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Services\Evaluasi\SumberEvaluasi;
use App\Services\Klasifikasi\KlienLayananMl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EvaluationController extends Controller
{
    public function summary(SumberEvaluasi $sumber): JsonResponse
    {
        return response()->json($sumber->summary());
    }

    public function run(
        Request $request,
        KlienLayananMl $mlClient,
        SumberEvaluasi $sumber,
        CatatAudit $audit,
    ): JsonResponse {
        $validated = $request->validate([
            'folds' => ['required', 'integer', Rule::in([5, 10])],
            'seed' => ['nullable', 'integer'],
        ]);

        $folds = (int) $validated['folds'];
        $seed = (int) ($validated['seed'] ?? 42);

        $cvResult = $mlClient->evaluate($folds, $seed);
        $summary = $sumber->saveCvFoldResult($folds, $cvResult);

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'run_evaluation', 'evaluasi', null, [
            'folds' => $folds,
            'seed' => $seed,
        ]);

        return response()->json($summary);
    }

    public function storeBlindTest(
        StoreBlindTestRequest $request,
        SumberEvaluasi $sumber,
        CatatAudit $audit,
    ): JsonResponse {
        $validated = $request->validated();

        $entry = $sumber->appendBlindTest(
            sampleId: $validated['sample_id'],
            systemDiet: $validated['system_diet'],
            expertDiet: $validated['expert_diet'],
            note: $validated['note'] ?? null,
        );

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'record_blind_test', 'evaluasi', $validated['sample_id'], [
            'agreed' => $entry['agreed'],
        ]);

        return response()->json($entry, 201);
    }
}
