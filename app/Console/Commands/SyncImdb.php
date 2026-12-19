<?php

namespace App\Console\Commands;

use App\Services\ImdbRatings;
use Illuminate\Console\Command;

class SyncImdb extends Command
{
    protected $signature = 'imdb:sync';

    protected $description = 'Perbarui rating dari dataset resmi IMDb';

    public function handle(ImdbRatings $imdb): int
    {
        $this->components->twoColumnDetail('ID IMDb baru', (string) $imdb->resolveIds());
        $this->components->twoColumnDetail('Rating diperbarui', (string) $imdb->updateRatings());

        return self::SUCCESS;
    }
}
