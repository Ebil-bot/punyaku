<?php

namespace App\Models;

use App\Enums\KelasDiet;
use App\Enums\StatusValidasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ResepMenu extends Model
{
    protected $table = 'resep_menu';

    public const UPDATED_AT = null;

    protected $fillable = [
        'pasien_id',
        'siklus_menu_id',
        'nama_menu',
        'kategori_diet',
        'status_validasi',
    ];

    protected $casts = [
        'pasien_id' => 'integer',
        'siklus_menu_id' => 'integer',
        'kategori_diet' => KelasDiet::class,
        'status_validasi' => StatusValidasi::class,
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
     * @return HasOne<EtiketSaji, $this>
     */
    public function etiketSaji(): HasOne
    {
        return $this->hasOne(EtiketSaji::class, 'resep_menu_id');
    }
}
