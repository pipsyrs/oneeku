<?php

namespace App\Services;

use App\Enums\VideoProvider;
use App\Models\Anime;
use App\Models\Episode;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class EpisodeImporter
{
    /** A range such as "Episode 01~04" is one video for several episodes, so it is skipped. */
    private const NUMBER = '/(?:Episode|Eps?\.?|#|第)\s*0*(\d{1,4})(?!\d|\s*[～〜~\-–]\s*\d)/iu';

    private const SEQUEL = '/\b(?:season\s*[2-9]|[2-9](?:nd|rd|th)\s+season|part\s*[2-9]|final season|II|III|IV|[2-9]$)/i';

    private const SEASON_MARK = '/\b(?:season\s*[2-9]|[2-9](?:nd|rd|th)\s+season|S[2-9](?:E\d+)?)\b/i';

    public function __construct(private YoutubeClient $youtube) {}

    public static function episodeNumber(string $title): ?int
    {
        return preg_match(self::NUMBER, $title, $match) && (int) $match[1] > 0 ? (int) $match[1] : null;
    }

    /** Mirror the official playlists from AniList plus any playlist that was pasted earlier. */
    public function sync(Anime $anime): SyncResult
    {
        $official = collect($anime->streaming_links)->map(fn ($link) => YoutubeClient::playlistId($link['url']))->filter()->unique();
        $pasted = $anime->episodes()->whereNotNull('playlist_id')->pluck('playlist_id')->unique()->diff($official);
        $result = new SyncResult;

        foreach ($official->merge($pasted) as $playlist) {
            try {
                $result = $result->merge($this->syncPlaylist($anime, $playlist, officialOnly: $official->contains($playlist)));
            } catch (RequestException|ConnectionException|LockTimeoutException) {
                // Deleted or private playlists are common; nothing is changed for them.
                $result->failed++;
            }
        }

        return $result;
    }

    /** Add, update and delete episodes so they match one playlist. Episodes managed by hand are left alone. */
    public function syncPlaylist(Anime $anime, string $playlistId, bool $officialOnly = false): SyncResult
    {
        ['videos' => $videos, 'complete' => $complete] = $this->youtube->playlist($playlistId);
        $videos = collect($videos)->filter(fn ($video) => YoutubeClient::videoId($video['id']))->keyBy('id');
        $candidates = $officialOnly ? $videos->filter(fn ($video) => $this->isSafeMatch($anime, $video)) : $videos;
        $candidates = $candidates->filter(fn ($video) => self::episodeNumber($video['title']));

        // One sync per title at a time: the button and the scheduler may overlap.
        return Cache::lock("episodes:{$anime->id}", 60)->block(10, fn () => DB::transaction(function () use ($anime, $playlistId, $videos, $candidates, $complete) {
            $result = new SyncResult;
            $episodes = $anime->episodes()->get()->keyBy('number');
            $used = Episode::where('provider', VideoProvider::Youtube)->whereIn('source', $candidates->keys())->pluck('source')->flip();

            foreach ($episodes as $number => $episode) {
                $this->adopt($episode, $playlistId, $videos->get($episode->source));

                if ($episode->playlist_id !== $playlistId || $videos->has($episode->source)) {
                    continue;
                }

                $replacement = $candidates->first(fn ($video) => self::episodeNumber($video['title']) === $number && ! $used->has($video['id']));

                if ($replacement) {
                    $episode->update(['source' => $replacement['id'], 'credit' => $replacement['channel'] ?: null]);
                    $used->put($replacement['id'], true);
                    $result->updated++;
                } elseif ($complete && $videos->isNotEmpty()) {
                    $episode->delete();
                    $episodes->forget($number);
                    $result->deleted++;
                }
            }

            foreach ($candidates as $id => $video) {
                $number = self::episodeNumber($video['title']);

                // Never attach one video to two titles.
                if ($episodes->has($number) || $used->has($id)) {
                    continue;
                }

                $episodes->put($number, $anime->episodes()->create([
                    'number' => $number,
                    'provider' => VideoProvider::Youtube,
                    'source' => $id,
                    'credit' => $video['channel'] ?: null,
                    'playlist_id' => $playlistId,
                ]));
                $used->put($id, true);
                $result->added++;
            }

            return $result;
        }));
    }

    /** Link an untouched episode that is identical to what this playlist would import. */
    private function adopt(Episode $episode, string $playlistId, ?array $video): void
    {
        if ($video && ! $episode->playlist_id && ! $episode->title
            && $episode->credit === ($video['channel'] ?: null)
            && self::episodeNumber($video['title']) === $episode->number) {
            $episode->update(['playlist_id' => $playlistId]);
        }
    }

    /** Seasons often share one playlist, so a sequel needs a season mark in the video title and vice versa. */
    private function isSafeMatch(Anime $anime, array $video): bool
    {
        $isSequel = preg_match(self::SEQUEL, $anime->title) || preg_match(self::SEQUEL, $anime->title_english ?? '');

        return in_array($video['channel_id'], config('oneeku.youtube.channels'), true)
            && (bool) $isSequel === (bool) preg_match(self::SEASON_MARK, $video['title'])
            && (! $anime->episodes_total || self::episodeNumber($video['title']) <= $anime->episodes_total);
    }
}
