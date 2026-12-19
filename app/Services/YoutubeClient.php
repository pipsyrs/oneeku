<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class YoutubeClient
{
    private const MAX_PAGES = 20;

    /** The public feed never lists more than this. */
    private const FEED_LIMIT = 15;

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

    /**
     * @return array{videos: list<array{id: string, title: string, channel_id: string, channel: string}>, complete: bool}
     *                                                                                                                    complete is false when the playlist may hold more videos than returned
     */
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
            return ['videos' => [], 'complete' => false];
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

        return ['videos' => $videos, 'complete' => count($videos) < self::FEED_LIMIT];
    }

    /** @throws YoutubeKeyRejected */
    private function fromApi(string $playlistId): array
    {
        $videos = [];
        $token = null;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            // The key goes in a header so it never ends up in logged URLs.
            $response = Http::timeout(20)
                ->withHeaders(['X-Goog-Api-Key' => config('oneeku.youtube.key')])
                ->get('https://www.googleapis.com/youtube/v3/playlistItems', array_filter([
                    'part' => 'snippet',
                    'maxResults' => 50,
                    'playlistId' => $playlistId,
                    'pageToken' => $token,
                ]));

            $reason = $response->json('error.errors.0.reason');

            // A private playlist is also a 403, but only concerns that playlist.
            if (in_array($response->status(), [400, 403], true) && $reason !== 'playlistItemsNotAccessible') {
                throw new YoutubeKeyRejected($reason ?? (string) $response->status());
            }

            $data = $response->throw()->json();

            foreach ($data['items'] ?? [] as $item) {
                $snippet = $item['snippet'];

                // Deleted and private videos stay listed, but without an owner.
                if (empty($snippet['videoOwnerChannelId'])) {
                    continue;
                }

                $videos[] = [
                    'id' => $snippet['resourceId']['videoId'],
                    'title' => $snippet['title'],
                    'channel_id' => $snippet['videoOwnerChannelId'],
                    'channel' => $snippet['videoOwnerChannelTitle'] ?? '',
                ];
            }

            if (! $token = $data['nextPageToken'] ?? null) {
                break;
            }
        }

        return ['videos' => $videos, 'complete' => $token === null];
    }
}
