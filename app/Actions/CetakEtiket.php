<?php

namespace App\Actions;

use App\Enums\StatusCetak;
use App\Models\EtiketSaji;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CetakEtiket
{
    public function __construct(
        private readonly CatatAudit $audit,
    ) {}

    public function execute(EtiketSaji $etiket, ?Pengguna $actor = null): EtiketSaji
    {
        if ($etiket->status_cetak !== StatusCetak::Ready) {
            throw new InvalidArgumentException('Etiket sudah dicetak dan tidak dapat dicetak ulang.');
        }

        $etiket->update([
            'status_cetak' => StatusCetak::Printed,
        ]);

        $this->audit->log($actor, 'print_etiket', 'etiket_saji', $etiket->id, [
            'pasien_id' => $etiket->pasien_id,
        ]);

        return $etiket->refresh();
    }

    /**
     * Mark all ready etiquettes on the given date (or all ready if null) as printed in one transaction.
     *
     * @return array<int, int>
     */
    public function executeAll(?string $tanggal = null, ?Pengguna $actor = null): array
    {
        $query = EtiketSaji::query()->where('status_cetak', StatusCetak::Ready->value);
        if ($tanggal !== null && $tanggal !== '') {
            $query->whereDate('created_at', $tanggal);
        }

        /** @var array<int, int> $printedIds */
        $printedIds = DB::transaction(function () use ($query, $actor): array {
            $items = $query->orderBy('id')->get();
            $ids = [];
            foreach ($items as $etiket) {
                $etiket->update(['status_cetak' => StatusCetak::Printed]);
                $this->audit->log($actor, 'print_etiket', 'etiket_saji', $etiket->id, [
                    'pasien_id' => $etiket->pasien_id,
                    'batch' => true,
                ]);
                $ids[] = $etiket->id;
            }

            return $ids;
        });

        return $printedIds;
    }
}
