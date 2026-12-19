<?php

namespace App\Enums;

enum AnimeStatus: string
{
    case Releasing = 'RELEASING';
    case Finished = 'FINISHED';
    case Upcoming = 'NOT_YET_RELEASED';
    case Cancelled = 'CANCELLED';
    case Hiatus = 'HIATUS';

    public function label(): string
    {
        return match ($this) {
            self::Releasing => 'Sedang tayang',
            self::Finished => 'Tamat',
            self::Upcoming => 'Segera tayang',
            self::Cancelled => 'Dibatalkan',
            self::Hiatus => 'Hiatus',
        };
    }
}
