<?php

namespace App\Actions;

use App\Enums\KelasDiet;
use App\Enums\StatusCetak;
use App\Enums\StatusValidasi;
use App\Models\EtiketSaji;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use App\Models\ResepMenu;
use App\Services\Audit\CatatAudit;
use App\Services\Konstrain\SumberSiklusMenu;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SetujuiResep
{
    public function __construct(
        private readonly SumberSiklusMenu $sumberSiklusMenu,
        private readonly CatatAudit $audit,
    ) {}

    /**
     * Save approved resep_menu and ready etiket_saji inside a single DB transaction.
     *
     * @param  array<int, string>|null  $customDaftarMenu
     * @return array{resep_menu: ResepMenu, etiket_saji: EtiketSaji}
     */
    public function execute(
        RekamMedisHarian $record,
        KelasDiet $dietFinal,
        int $menuId,
        ?string $alasanPerubahan = null,
        ?string $customNamaMenu = null,
        ?array $customDaftarMenu = null,
        ?Pengguna $actor = null,
    ): array {
        $modelDiet = $record->hasil_klasifikasi_diet;
        $dietChanged = $modelDiet === null || $modelDiet !== $dietFinal;

        if ($modelDiet !== null && $modelDiet !== $dietFinal && trim((string) $alasanPerubahan) === '') {
            throw new InvalidArgumentException('Alasan perubahan wajib diisi bila diet final berbeda dari rekomendasi model.');
        }

        $menuEntry = $menuId > 0 ? $this->sumberSiklusMenu->findById($menuId) : null;
        if ($menuId > 0 && $menuEntry === null && $customNamaMenu === null) {
            throw new InvalidArgumentException("Menu siklus dengan ID {$menuId} tidak ditemukan.");
        }

        $namaMenu = $customNamaMenu !== null && trim($customNamaMenu) !== ''
            ? trim($customNamaMenu)
            : (string) ($menuEntry['nama_paket'] ?? "Menu Manual {$dietFinal->value}");

        $daftarMenu = $customDaftarMenu !== null && $customDaftarMenu !== []
            ? array_values(array_map('strval', $customDaftarMenu))
            : (is_array($menuEntry['komponen'] ?? null)
                ? array_values(array_map('strval', $menuEntry['komponen']))
                : [$namaMenu]);

        $pasien = $record->pasien;

        /** @var array{resep_menu: ResepMenu, etiket_saji: EtiketSaji} $result */
        $result = DB::transaction(static function () use ($pasien, $menuId, $namaMenu, $dietFinal, $daftarMenu): array {
            $resep = ResepMenu::query()->create([
                'pasien_id' => $pasien->id,
                'siklus_menu_id' => $menuId,
                'nama_menu' => $namaMenu,
                'kategori_diet' => $dietFinal,
                'status_validasi' => StatusValidasi::Approved,
            ]);

            $etiket = EtiketSaji::query()->create([
                'pasien_id' => $pasien->id,
                'resep_menu_id' => $resep->id,
                'nomor_kamar' => $pasien->kamar,
                'jenis_diet' => $dietFinal,
                'daftar_menu' => $daftarMenu,
                'status_cetak' => StatusCetak::Ready,
            ]);

            return ['resep_menu' => $resep, 'etiket_saji' => $etiket];
        });

        $this->audit->log($actor, 'validate_prescription', 'resep_menu', $result['resep_menu']->id, [
            'record_id' => $record->id,
            'pasien_id' => $pasien->id,
            'etiket_id' => $result['etiket_saji']->id,
            'diet_changed' => $dietChanged,
            'alasan_perubahan' => $alasanPerubahan ? trim($alasanPerubahan) : null,
        ]);

        return $result;
    }
}
