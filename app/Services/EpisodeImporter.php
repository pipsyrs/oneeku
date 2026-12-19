<?php

namespace App\Services;

use App\Enums\VideoProvider;
use App\Models\Anime;
use App\Models\Episode;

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

    /** Import from the official playlists AniList lists for this title. */
    public function importOfficial(Anime $anime): int
    {
        $count = 0;

        foreach ($anime->streaming_links ?? [] as $link) {
            if ($playlist = YoutubeClient::playlistId($link['url'])) {
                $count += $this->importPlaylist($anime, $playlist, officialOnly: true);
            }
        }

        return $count;
    }

    public function importPlaylist(Anime $anime, string $playlistId, bool $officialOnly = false): int
    {
        $videos = array_filter(
            $this->youtube->playlist($playlistId),
            fn (array $video) => self::episodeNumber($video['title'])
                && YoutubeClient::videoId($video['id'])
                && (! $officialOnly || $this->isSafeMatch($anime, $video)),
        );

        $numbers = $anime->episodes()->pluck('number')->flip();
        $used = Episode::where('provider', VideoProvider::Youtube)->whereIn('source', array_column($videos, 'id'))->pluck('source')->flip();
        $count = 0;

        foreach ($videos as $video) {
            $number = self::episodeNumber($video['title']);

            // Never overwrite an episode, and never attach one video to two titles.
            if ($numbers->has($number) || $used->has($video['id'])) {
                continue;
            }

            $anime->episodes()->create([
                'number' => $number,
                'provider' => VideoProvider::Youtube,
                'source' => $video['id'],
                'credit' => $video['channel'] ?: null,
            ]);
            $numbers->put($number, true);
            $used->put($video['id'], true);
            $count++;
        }

        return $count;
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
