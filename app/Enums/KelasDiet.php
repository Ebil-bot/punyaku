<?php

namespace App\Enums;

enum KelasDiet: string
{
    case TKTP = 'TKTP';
    case Lambung = 'Lambung';
    case RGaram = 'R. Garam';
    case RSerat = 'R. Serat';
    case DM = 'DM';
    case DM_RGaram = 'DM + R. Garam';
    case DM_Lambung = 'DM + Lambung';
    case Lambung_RGaram = 'Lambung + R. Garam';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }

    /**
     * @return array{primary: string, secondary: string|null, pattern: string}
     */
    public function visualTokens(): array
    {
        return match ($this) {
            self::DM => ['primary' => '#2F6FB5', 'secondary' => null, 'pattern' => 'diet-pattern-dm'],
            self::RGaram => ['primary' => '#D9822B', 'secondary' => null, 'pattern' => 'diet-pattern-rgaram'],
            self::Lambung => ['primary' => '#E0B72E', 'secondary' => null, 'pattern' => 'diet-pattern-lambung'],
            self::RSerat => ['primary' => '#4C9A5B', 'secondary' => null, 'pattern' => 'diet-pattern-rserat'],
            self::TKTP => ['primary' => '#7A5BB0', 'secondary' => null, 'pattern' => 'diet-pattern-tktp'],
            self::DM_RGaram => ['primary' => '#2F6FB5', 'secondary' => '#D9822B', 'pattern' => 'diet-pattern-dm-rgaram'],
            self::DM_Lambung => ['primary' => '#2F6FB5', 'secondary' => '#E0B72E', 'pattern' => 'diet-pattern-dm-lambung'],
            self::Lambung_RGaram => ['primary' => '#E0B72E', 'secondary' => '#D9822B', 'pattern' => 'diet-pattern-lambung-rgaram'],
        };
    }
}
