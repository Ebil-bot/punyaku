<?php

namespace App\Http\Controllers\Web;

use App\Actions\CetakEtiket;
use App\Enums\Peran;
use App\Enums\StatusCetak;
use App\Http\Controllers\Controller;
use App\Models\EtiketSaji;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class DaftarBakiController extends Controller
{
    public function index(Request $request, CatatAudit $audit): Response
    {
        $tanggal = trim((string) $request->query('tanggal', ''));
        $query = EtiketSaji::query()->with('pasien')->orderBy('nomor_kamar')->orderBy('id');
        if ($tanggal !== '') {
            $query->whereDate('created_at', $tanggal);
        }

        $grouped = $query->get()->map(static function (EtiketSaji $e) use ($audit): array {
            return [
                'id' => $e->id,
                'nomor_kamar' => $e->nomor_kamar,
                'jenis_diet' => $e->jenis_diet->value,
                'pattern' => $e->jenis_diet->visualTokens()['pattern'],
                'pasien_nama' => $e->pasien->nama,
                'pasien_no_rm' => $e->pasien->no_rm,
                'daftar_menu' => $e->daftar_menu,
                'status_cetak' => $e->status_cetak->value,
                'printed_at' => $e->status_cetak === StatusCetak::Printed ? $audit->lastPrintedAt($e->id) : null,
            ];
        })->groupBy('nomor_kamar')->map(static fn ($items, $kamar): array => [
            'kamar' => $kamar,
            'items' => $items->values()->all(),
        ])->values();

        $user = $request->user();
        $readyCount = EtiketSaji::query()->where('status_cetak', StatusCetak::Ready->value)->count();

        return Inertia::render('DaftarBaki', [
            'groups' => $grouped,
            'tanggal' => $tanggal,
            'readyCount' => $readyCount,
            'isJuruMasak' => $user instanceof Pengguna && $user->role === Peran::JuruMasak,
        ]);
    }

    public function printOne(Request $request, EtiketSaji $etiket, CetakEtiket $cetakAction): RedirectResponse
    {
        $actor = $request->user();
        try {
            $cetakAction->execute($etiket, $actor instanceof Pengguna ? $actor : null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['print' => $e->getMessage()]);
        }

        return back()->with('status', "Etiket #{$etiket->id} ditandai tercetak.");
    }

    public function printAll(Request $request, CetakEtiket $cetakAction): RedirectResponse
    {
        $tanggal = trim((string) $request->input('tanggal', ''));
        $actor = $request->user();
        $ids = $cetakAction->executeAll(
            $tanggal !== '' ? $tanggal : null,
            $actor instanceof Pengguna ? $actor : null,
        );

        return back()->with('status', count($ids).' etiket ditandai tercetak.');
    }
}
