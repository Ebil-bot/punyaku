<?php

namespace App\Enums;

enum KelompokUmur: string
{
    case KurangDari35 = '<35';
    case Antara35Dan55 = '35–55';
    case LebihDari55 = '>55';

    public static function fromUsia(int $usia): self
    {
        if ($usia < 35) {
            return self::KurangDari35;
        }
        if ($usia <= 55) {
            return self::Antara35Dan55;
        }

        return self::LebihDari55;
    }

    public static function normalize(string $value): self
    {
        $normalized = str_replace('-', '–', trim($value));

        return self::from($normalized);
    }
}
