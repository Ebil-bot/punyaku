<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';

    public const UPDATED_AT = null;

    protected $fillable = [
        'username',
        'password_hash',
        'role',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'role' => Peran::class,
        'created_at' => 'datetime',
    ];

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function hasRole(Peran ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
