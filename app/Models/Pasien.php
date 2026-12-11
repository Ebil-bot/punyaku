<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pasien extends Model
{
    protected $table = 'pasien';

    public const UPDATED_AT = null;

    protected $fillable = [
        'no_rm',
        'nama',
        'usia',
        'jenis_kelamin',
        'kamar',
    ];

    protected $casts = [
        'usia' => 'integer',
        'jenis_kelamin' => JenisKelamin::class,
        'created_at' => 'datetime',
    ];

    /**
     * @return HasMany<RekamMedisHarian, $this>
     */
    public function rekamMedisHarian(): HasMany
    {
        return $this->hasMany(RekamMedisHarian::class, 'pasien_id');
    }

    /**
     * @return HasOne<RekamMedisHarian, $this>
     */
    public function latestRecord(): HasOne
    {
        return $this->hasOne(RekamMedisHarian::class, 'pasien_id')->latestOfMany('id');
    }

    /**
     * @return HasMany<ResepMenu, $this>
     */
    public function resepMenu(): HasMany
    {
        return $this->hasMany(ResepMenu::class, 'pasien_id');
    }

    /**
     * @return HasMany<EtiketSaji, $this>
     */
    public function etiketSaji(): HasMany
    {
        return $this->hasMany(EtiketSaji::class, 'pasien_id');
    }

    /**
     * @return HasOne<EtiketSaji, $this>
     */
    public function latestEtiket(): HasOne
    {
        return $this->hasOne(EtiketSaji::class, 'pasien_id')->latestOfMany('id');
    }
}
