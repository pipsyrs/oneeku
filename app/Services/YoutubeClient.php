<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class YoutubeClient
{
    private const MAX_PAGES = 20;

    /** Accepts a bare id or any usual YouTube URL. */
    public static function videoId(?string $input): ?string
    {
        $pattern = '~^(?:https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/)|youtu\.be/))?([\w-]{11})(?:[?&#/].*)?$~';

        return preg_match($pattern, trim($input ?? ''), $match) ? $match[1] : null;
    }

    public static function playlistId(?string $input): ?string
    {
        $pattern = '~^(?:https?://(?:www\.|m\.)?youtube\.com/[^#]*[?&]list=)?(PL[\w-]{10,60})(?:[&#].*)?$~';

        return preg_match($pattern, trim($input ?? ''), $match) ? $match[1] : null;
    }

    /** @return list<array{id: string, title: string, channel_id: string, channel: string}> */
    public function playlist(string $playlistId): array
    {
        return config('oneeku.youtube.key') ? $this->fromApi($playlistId) : $this->fromFeed($playlistId);
    }

    private function fromFeed(string $playlistId): array
    {
        $body = Http::timeout(20)
            ->get('https://www.youtube.com/feeds/videos.xml', ['playlist_id' => $playlistId])
            ->throw()
            ->body();

        try {
            $feed = new \SimpleXMLElement($body, LIBXML_NONET);
        } catch (Throwable) {
            return [];
        }

        $videos = [];

        foreach ($feed->entry as $entry) {
            $yt = $entry->children('yt', true);
            $videos[] = [
                'id' => (string) $yt->videoId,
                'title' => (string) $entry->title,
                'channel_id' => (string) $yt->channelId,
                'channel' => (string) $entry->author->name,
            ];
        }

        return $videos;
    }

    private function fromApi(string $playlistId): array
    {
        $videos = [];
        $token = null;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            // The key goes in a header so it never ends up in logged URLs.
            $data = Http::timeout(20)
                ->withHeaders(['X-Goog-Api-Key' => config('oneeku.youtube.key')])
                ->get('https://www.googleapis.com/youtube/v3/playlistItems', array_filter([
                    'part' => 'snippet',
                    'maxResults' => 50,
                    'playlistId' => $playlistId,
                    'pageToken' => $token,
                ]))
                ->throw()
                ->json();

            foreach ($data['items'] ?? [] as $item) {
                $snippet = $item['snippet'];
                $videos[] = [
                    'id' => $snippet['resourceId']['videoId'],
                    'title' => $snippet['title'],
                    'channel_id' => $snippet['videoOwnerChannelId'] ?? '',
                    'channel' => $snippet['videoOwnerChannelTitle'] ?? '',
                ];
            }

            if (! $token = $data['nextPageToken'] ?? null) {
                break;
            }
        }

        return $videos;
    }
}
