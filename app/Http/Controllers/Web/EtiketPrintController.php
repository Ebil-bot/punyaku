<?php

namespace App\Http\Controllers\Web;

use App\Actions\CetakEtiket;
use App\Enums\StatusCetak;
use App\Http\Controllers\Controller;
use App\Models\EtiketSaji;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EtiketPrintController extends Controller
{
    public function show(Request $request, EtiketSaji $etiket, CetakEtiket $cetakAction): Response
    {
        $etiket->load('pasien');
        $alergen = array_values(array_filter(array_map(
            static fn (string $s): string => trim($s),
            explode(',', (string) $request->query('alergen', ''))
        ), static fn (string $s): bool => $s !== ''));

        $monokrom = $request->boolean('monokrom');

        if ($request->boolean('mark_printed') && $etiket->status_cetak === StatusCetak::Ready) {
            $actor = $request->user();
            $etiket = $cetakAction->execute($etiket, $actor instanceof Pengguna ? $actor : null);
            $etiket->load('pasien');
        }

        return Inertia::render('EtiketPrint', [
            'etiket' => [
                'id' => $etiket->id,
                'nomor_kamar' => $etiket->nomor_kamar,
                'jenis_diet' => $etiket->jenis_diet->value,
                'pattern' => $etiket->jenis_diet->visualTokens()['pattern'],
                'status_cetak' => $etiket->status_cetak->value,
                'daftar_menu' => $etiket->daftar_menu,
                'pasien_nama' => $etiket->pasien->nama,
                'pasien_no_rm' => $etiket->pasien->no_rm,
            ],
            'alergen' => $alergen,
            'monokrom' => $monokrom,
        ]);
    }

    public function batch(Request $request): Response
    {
        $tanggal = trim((string) $request->query('tanggal', ''));
        $monokrom = $request->boolean('monokrom');

        $query = EtiketSaji::query()->with('pasien')->orderBy('nomor_kamar')->orderBy('id');
        if ($tanggal !== '') {
            $query->whereDate('created_at', $tanggal);
        }

        $etikets = $query->get()->map(static fn (EtiketSaji $etiket): array => [
            'id' => $etiket->id,
            'nomor_kamar' => $etiket->nomor_kamar,
            'jenis_diet' => $etiket->jenis_diet->value,
            'pattern' => $etiket->jenis_diet->visualTokens()['pattern'],
            'status_cetak' => $etiket->status_cetak->value,
            'daftar_menu' => $etiket->daftar_menu,
            'pasien_nama' => $etiket->pasien->nama,
            'pasien_no_rm' => $etiket->pasien->no_rm,
        ])->values();

        return Inertia::render('EtiketBatchPrint', [
            'etikets' => $etikets,
            'tanggal' => $tanggal,
            'monokrom' => $monokrom,
        ]);
    }
}
