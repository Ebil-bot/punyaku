<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Pengguna;

class ResepMenuPolicy
{
    public function validate(Pengguna $user): bool
    {
        return $user->hasRole(Peran::AhliGizi);
    }
}
