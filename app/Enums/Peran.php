<?php

namespace App\Enums;

enum Peran: string
{
    case Admin = 'admin';
    case AhliGizi = 'ahli_gizi';
    case JuruMasak = 'juru_masak';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::AhliGizi => 'Ahli Gizi',
            self::JuruMasak => 'Juru Masak',
        };
    }

    public function dashboardPath(): string
    {
        return match ($this) {
            self::Admin => '/antrean',
            self::AhliGizi => '/antrean',
            self::JuruMasak => '/baki',
        };
    }
}
