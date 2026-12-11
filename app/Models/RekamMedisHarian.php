<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\KelasDiet;
use App\Enums\KelompokUmur;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekamMedisHarian extends Model
{
    protected $table = 'rekam_medis_harian';

    public const UPDATED_AT = null;

    protected $fillable = [
        'pasien_id',
        'tanggal',
        'diagnosa_medis',
        'kelompok_umur',
        'jenis_kelamin',
        'hasil_klasifikasi_diet',
    ];

    protected $casts = [
        'pasien_id' => 'integer',
        'tanggal' => 'date',
        'kelompok_umur' => KelompokUmur::class,
        'jenis_kelamin' => JenisKelamin::class,
        'hasil_klasifikasi_diet' => KelasDiet::class,
        'created_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }
}
