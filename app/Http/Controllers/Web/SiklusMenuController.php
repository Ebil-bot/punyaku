<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Services\Konstrain\MenuCycleInvalidException;
use App\Services\Konstrain\SumberSiklusMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SiklusMenuController extends Controller
{
    public function index(Request $request, SumberSiklusMenu $sumber): Response
    {
        $hari = trim((string) $request->query('hari', ''));
        $cycle = $sumber->read();
        $paket = $cycle['paket'];
        if ($hari !== '') {
            $targetHari = (int) $hari;
            $paket = array_values(array_filter(
                $paket,
                static fn (array $item): bool => (int) ($item['hari'] ?? 0) === $targetHari
            ));
        }

        return Inertia::render('SiklusMenu', [
            'versi' => $cycle['versi'],
            'paket' => $paket,
            'hariFilter' => $hari,
        ]);
    }

    public function upload(Request $request, SumberSiklusMenu $sumber, CatatAudit $audit): RedirectResponse
    {
        $request->validate([
            'menuFile' => ['required', 'file', 'mimes:json,txt'],
        ]);

        $raw = (string) file_get_contents($request->file('menuFile')->getRealPath());
        try {
            $updated = $sumber->replaceFromJsonString($raw);
            $actor = $request->user();
            $audit->log($actor instanceof Pengguna ? $actor : null, 'update_menu_cycle_ui', 'siklus_menu', null, [
                'versi' => $updated['versi'],
                'paket_count' => count($updated['paket']),
            ]);

            return back()->with('status', 'Siklus menu diperbarui ('.count($updated['paket']).' paket).');
        } catch (MenuCycleInvalidException $e) {
            return back()->with('uploadErrors', $e->errors !== [] ? $e->errors : [$e->getMessage()]);
        }
    }
}
