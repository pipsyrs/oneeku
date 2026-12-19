<?php

namespace App\Console\Commands;

use App\Enums\AnimeStatus;
use App\Models\Anime;
use App\Services\EpisodeImporter;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

class SyncEpisodes extends Command
{
    protected $signature = 'episodes:sync {--all : Periksa ulang anime tamat yang sudah punya episode}';

    protected $description = 'Ambil episode dari playlist YouTube resmi';

    public function handle(EpisodeImporter $importer): int
    {
        $total = 0;

        // Oldest first, so a playlist shared by several seasons goes to the first one.
        Anime::where('streaming_links', 'like', '%playlist%')
            ->unless($this->option('all'), fn ($q) => $q->where(
                fn ($q) => $q->where('status', AnimeStatus::Releasing)->orDoesntHave('episodes'),
            ))
            ->orderBy('season_year')
            ->orderBy('anilist_id')
            ->get()
            ->each(function (Anime $anime) use ($importer, &$total) {
                try {
                    if ($count = $importer->importOfficial($anime)) {
                        $this->components->twoColumnDetail($anime->title, "{$count} episode");
                        $total += $count;
                    }
                } catch (RequestException|ConnectionException $e) {
                    // Deleted or private playlists are common; keep going.
                    $this->components->warn("{$anime->title}: playlist tidak bisa dibaca.");
                }
            });

        $this->components->info("{$total} episode ditambahkan.");

        return self::SUCCESS;
    }
}
