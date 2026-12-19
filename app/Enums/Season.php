<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum Season: string
{
    case Winter = 'WINTER';
    case Spring = 'SPRING';
    case Summer = 'SUMMER';
    case Fall = 'FALL';

    public static function at(CarbonInterface $date): self
    {
        return self::cases()[intdiv($date->month - 1, 3)];
    }

    public function label(): string
    {
        return match ($this) {
            self::Winter => 'Musim dingin',
            self::Spring => 'Musim semi',
            self::Summer => 'Musim panas',
            self::Fall => 'Musim gugur',
        };
    }
}
