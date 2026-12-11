<?php

namespace App\Models;

use App\Enums\KelasDiet;
use App\Enums\StatusCetak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtiketSaji extends Model
{
    protected $table = 'etiket_saji';

    public const UPDATED_AT = null;

    protected $fillable = [
        'pasien_id',
        'resep_menu_id',
        'nomor_kamar',
        'jenis_diet',
        'daftar_menu',
        'status_cetak',
    ];

    protected $casts = [
        'pasien_id' => 'integer',
        'resep_menu_id' => 'integer',
        'jenis_diet' => KelasDiet::class,
        'daftar_menu' => 'array',
        'status_cetak' => StatusCetak::class,
        'created_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }

    /**
     * @return BelongsTo<ResepMenu, $this>
     */
    public function resepMenu(): BelongsTo
    {
        return $this->belongsTo(ResepMenu::class, 'resep_menu_id');
    }
}
