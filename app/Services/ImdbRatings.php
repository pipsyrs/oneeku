<?php

namespace App\Services;

use App\Models\Anime;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Ratings come from IMDb's own daily dataset, so no API key is needed. */
class ImdbRatings
{
    private const MAPPING_BATCH = 100;

    /** Find the IMDb id of titles that have not been looked up in the last week. */
    public function resolveIds(): int
    {
        $found = 0;

        Anime::whereNull('imdb_id')
            ->where(fn ($q) => $q->whereNull('imdb_checked_at')->orWhere('imdb_checked_at', '<', now()->subWeek()))
            ->select(['id', 'anilist_id'])
            ->chunkById(self::MAPPING_BATCH, function ($animes) use (&$found) {
                $rows = Http::withUserAgent(config('oneeku.user_agent'))
                    ->timeout(30)
                    ->post(config('oneeku.id_mapping_url'), $animes->map(fn ($a) => ['anilist' => $a->anilist_id])->all())
                    ->throw()
                    ->json();

                $ids = collect($rows)->filter()->pluck('imdb', 'anilist');

                foreach ($animes as $anime) {
                    $id = $ids->get($anime->anilist_id);
                    $id = is_string($id) && preg_match('/^tt\d{7,10}$/', $id) ? $id : null;
                    $anime->forceFill(['imdb_id' => $id, 'imdb_checked_at' => now()])->save();
                    $found += $id ? 1 : 0;
                }
            });

        return $found;
    }

    /** @return int number of IMDb titles with a rating */
    public function updateRatings(): int
    {
        $wanted = Anime::whereNotNull('imdb_id')->distinct()->pluck('imdb_id')->flip()->all();

        if (! $wanted) {
            return 0;
        }

        $updated = 0;
        $file = gzopen($this->dataset(), 'rb') ?: throw new RuntimeException('Dataset rating IMDb tidak bisa dibuka.');

        while (($line = gzgets($file)) !== false) {
            [$id, $rating, $votes] = explode("\t", rtrim($line)) + [1 => null, 2 => null];

            if (isset($wanted[$id]) && is_numeric($rating)) {
                Anime::where('imdb_id', $id)->update(['imdb_rating' => $rating, 'imdb_votes' => (int) $votes]);
                $updated++;
            }
        }

        gzclose($file);

        return $updated;
    }

    /** Path of the dataset, downloaded at most once a day. */
    private function dataset(): string
    {
        $path = storage_path('app/private/imdb/title.ratings.tsv.gz');

        if (! File::exists($path) || File::lastModified($path) < now()->subDay()->getTimestamp()) {
            File::ensureDirectoryExists(dirname($path));
            $temp = $path.'.'.getmypid();

            try {
                Http::withUserAgent(config('oneeku.user_agent'))->timeout(120)->sink($temp)->get(config('oneeku.imdb_ratings_url'))->throw();
                File::move($temp, $path);
            } finally {
                File::delete($temp);
            }
        }

        return $path;
    }
}
