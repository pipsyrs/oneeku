<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class AniListClient
{
    private const QUERY = <<<'GQL'
    query ($page: Int, $perPage: Int, $sort: [MediaSort], $season: MediaSeason, $seasonYear: Int, $search: String, $ids: [Int]) {
      Page(page: $page, perPage: $perPage) {
        media(type: ANIME, isAdult: false, sort: $sort, season: $season, seasonYear: $seasonYear, search: $search, id_in: $ids) {
          id
          title { romaji english native }
          description(asHtml: false)
          coverImage { extraLarge color }
          bannerImage format status season seasonYear episodes duration averageScore popularity genres
          studios(isMain: true) { nodes { name } }
          trailer { id site }
          nextAiringEpisode { airingAt episode }
          externalLinks { site url type }
        }
      }
    }
    GQL;

    /**
     * @param  array<string, mixed>  $variables  omit a key to leave that filter off
     * @return list<array<string, mixed>>
     */
    public function media(array $variables): array
    {
        return $this->http()
            ->post(config('oneeku.anilist_url'), [
                'query' => self::QUERY,
                'variables' => $variables + ['page' => 1, 'perPage' => 50],
            ])
            ->throw()
            ->json('data.Page.media') ?? [];
    }

    private function http(): PendingRequest
    {
        return Http::withUserAgent(config('oneeku.user_agent'))
            ->timeout(20)
            // AniList answers 429 with a one minute window.
            ->retry([2000, 60000], when: fn ($e) => ! app()->runningUnitTests() && app()->runningInConsole(), throw: false);
    }
}
