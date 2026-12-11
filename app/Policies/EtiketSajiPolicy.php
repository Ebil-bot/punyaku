<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Pengguna;

class EtiketSajiPolicy
{
    public function viewAny(Pengguna $user): bool
    {
        return $user->hasRole(Peran::AhliGizi, Peran::JuruMasak);
    }

    public function print(Pengguna $user): bool
    {
        return $user->hasRole(Peran::JuruMasak);
    }
}
