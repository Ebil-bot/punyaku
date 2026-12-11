<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Pengguna;

class PenggunaPolicy
{
    public function manage(Pengguna $user): bool
    {
        return $user->hasRole(Peran::Admin);
    }
}
