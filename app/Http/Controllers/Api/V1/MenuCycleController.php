<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Services\Konstrain\SumberSiklusMenu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuCycleController extends Controller
{
    public function show(SumberSiklusMenu $sumber): JsonResponse
    {
        return response()->json($sumber->read());
    }

    public function update(Request $request, SumberSiklusMenu $sumber, CatatAudit $audit): JsonResponse
    {
        $rawJson = $request->hasFile('file')
            ? (string) file_get_contents($request->file('file')->getRealPath())
            : $request->getContent();

        $updated = $sumber->replaceFromJsonString($rawJson);
        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'update_menu_cycle', 'siklus_menu', null, [
            'versi' => $updated['versi'],
            'paket_count' => count($updated['paket']),
        ]);

        return response()->json($updated);
    }
}
