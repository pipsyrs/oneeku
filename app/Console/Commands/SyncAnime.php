<?php

namespace App\Console\Commands;

use App\Enums\AnimeStatus;
use App\Enums\Season;
use App\Models\Anime;
use App\Services\AniListClient;
use App\Services\AnimeImporter;
use Illuminate\Console\Command;

class SyncAnime extends Command
{
    protected $signature = 'anime:sync {--pages=1 : Jumlah halaman (50 judul) per daftar}';

    protected $description = 'Ambil katalog dan jadwal tayang dari AniList';

    public function handle(AniListClient $client, AnimeImporter $importer): int
    {
        $pages = max(1, min(40, (int) $this->option('pages')));
        $current = ['season' => Season::at(now())->value, 'seasonYear' => now()->year];
        $lists = [
            'Sedang ramai' => ['sort' => ['TRENDING_DESC']],
            'Musim ini' => ['sort' => ['POPULARITY_DESC']] + $current,
            'Paling populer' => ['sort' => ['POPULARITY_DESC']],
            'Nilai tertinggi' => ['sort' => ['SCORE_DESC']],
        ];

        foreach ($lists as $label => $variables) {
            $total = 0;

            for ($page = 1; $page <= $pages; $page++) {
                $media = $client->media($variables + ['page' => $page]);
                $total += $importer->import($media)->count();

                if (count($media) < 50) {
                    break;
                }
            }

            $this->components->twoColumnDetail($label, "{$total} judul");
        }

        $this->refreshSchedule($client, $importer);

        return self::SUCCESS;
    }

    /** Titles that are airing or upcoming but fell out of the lists above. */
    private function refreshSchedule(AniListClient $client, AnimeImporter $importer): void
    {
        $ids = Anime::whereIn('status', [AnimeStatus::Releasing, AnimeStatus::Upcoming])
            ->where('synced_at', '<', now()->subHour())
            ->pluck('anilist_id');

        foreach ($ids->chunk(50) as $chunk) {
            $importer->import($client->media(['ids' => $chunk->values()->all()]));
        }

        $this->components->twoColumnDetail('Jadwal diperbarui', "{$ids->count()} judul");
    }
}
