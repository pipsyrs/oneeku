<?php

namespace App\Services;

use RuntimeException;

/** The API key is wrong, restricted or out of quota, so every further call would fail too. */
class YoutubeKeyRejected extends RuntimeException
{
    public function __construct(string $reason)
    {
        parent::__construct($reason === 'quotaExceeded'
            ? 'Kuota harian YouTube API habis. Coba lagi besok.'
            : "YouTube menolak API key ({$reason}). Periksa YOUTUBE_API_KEY dan pembatasannya di Google Cloud.");
    }
}
