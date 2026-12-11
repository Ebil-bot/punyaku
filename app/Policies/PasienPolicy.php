<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Pengguna;

class PasienPolicy
{
    public function viewAny(Pengguna $user): bool
    {
        return $user->hasRole(Peran::AhliGizi, Peran::Admin);
    }

    public function create(Pengguna $user): bool
    {
        return $user->hasRole(Peran::AhliGizi, Peran::Admin);
    }

    public function update(Pengguna $user): bool
    {
        return $user->hasRole(Peran::AhliGizi, Peran::Admin);
    }
}
