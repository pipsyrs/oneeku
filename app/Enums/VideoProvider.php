<?php

namespace App\Enums;

enum VideoProvider: string
{
    case Youtube = 'youtube';
    case File = 'file';

    public function label(): string
    {
        return match ($this) {
            self::Youtube => 'YouTube',
            self::File => 'File video (MP4/WebM)',
        };
    }
}
