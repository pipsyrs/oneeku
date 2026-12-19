<?php

namespace App\Enums;

enum AnimeFormat: string
{
    case Tv = 'TV';
    case TvShort = 'TV_SHORT';
    case Movie = 'MOVIE';
    case Special = 'SPECIAL';
    case Ova = 'OVA';
    case Ona = 'ONA';
    case Music = 'MUSIC';

    public function label(): string
    {
        return match ($this) {
            self::Tv => 'Serial TV',
            self::TvShort => 'Serial pendek',
            self::Movie => 'Film',
            self::Special => 'Spesial',
            self::Ova => 'OVA',
            self::Ona => 'ONA',
            self::Music => 'Musik',
        };
    }
}
