<?php

namespace App\Services;

use App\Enums\AnimeFormat;
use App\Enums\AnimeStatus;
use App\Enums\Season;
use App\Models\Anime;
use App\Models\Genre;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AnimeImporter
{
    /** @var array<string, string> genre name => id */
    private array $genres = [];

    /**
     * @param  list<array<string, mixed>>  $media
     * @return Collection<int, Anime>
     */
    public function import(array $media): Collection
    {
        $existing = Anime::whereIn('anilist_id', array_column($media, 'id'))->get()->keyBy('anilist_id');

        return DB::transaction(fn () => collect($media)->map(
            fn (array $item) => $this->save($existing->get($item['id']) ?? new Anime(['anilist_id' => $item['id']]), $item),
        ));
    }

    /** @param array<string, mixed> $item */
    private function save(Anime $anime, array $item): Anime
    {
        $title = $item['title']['romaji'] ?? $item['title']['english'] ?? $item['title']['native'];
        $airing = $item['nextAiringEpisode'] ?? null;
        $trailer = $item['trailer'] ?? null;

        $anime->fill([
            'title' => Str::limit($title, 250),
            'title_english' => $item['title']['english'] ?? null,
            'title_native' => $item['title']['native'] ?? null,
            'studio' => $item['studios']['nodes'][0]['name'] ?? null,
            'cover_url' => $this->https($item['coverImage']['extraLarge'] ?? null),
            'banner_url' => $this->https($item['bannerImage'] ?? null),
            'color' => preg_match('/^#[0-9a-f]{6}$/i', $item['coverImage']['color'] ?? '') ? $item['coverImage']['color'] : null,
            'trailer_youtube_id' => ($trailer['site'] ?? null) === 'youtube' ? YoutubeClient::videoId($trailer['id']) : null,
            'streaming_links' => $this->streamingLinks($item['externalLinks'] ?? []),
            'format' => AnimeFormat::tryFrom($item['format'] ?? ''),
            'status' => AnimeStatus::tryFrom($item['status'] ?? ''),
            'season' => Season::tryFrom($item['season'] ?? ''),
            'season_year' => $item['seasonYear'] ?? null,
            'episodes_total' => $item['episodes'] ?? null,
            'duration' => $item['duration'] ?? null,
            'popularity' => $item['popularity'] ?? 0,
            'anilist_score' => $item['averageScore'] ?? null,
            'next_airing_at' => $airing ? Carbon::createFromTimestamp($airing['airingAt'], config('app.timezone')) : null,
            'next_airing_episode' => $airing['episode'] ?? null,
            'synced_at' => now(),
        ]);

        // Slug and synopsis are only set once, so dashboard edits and URLs survive a sync.
        if (! $anime->exists) {
            $anime->slug = $this->slug($title, $item['id']);
            $anime->synopsis = $this->plainText($item['description'] ?? null);
        }

        $anime->save();
        $anime->genres()->sync(array_map($this->genreId(...), $item['genres'] ?? []));

        return $anime;
    }

    private function slug(string $title, int $anilistId): string
    {
        $slug = Str::limit(Str::slug($title), 200, '') ?: 'anime';

        return Anime::where('slug', $slug)->exists() ? "{$slug}-{$anilistId}" : $slug;
    }

    private function genreId(string $name): string
    {
        return $this->genres[$name] ??= Genre::firstOrCreate(['name' => $name], ['slug' => Str::slug($name)])->id;
    }

    private function plainText(?string $html): ?string
    {
        $text = html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $html ?? '')), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace("/\s*\n\s*/", "\n\n", $text)) ?: null;
    }

    /**
     * @param  list<array<string, mixed>>  $links
     * @return list<array{site: string, url: string}>
     */
    private function streamingLinks(array $links): array
    {
        return collect($links)
            ->filter(fn ($link) => ($link['type'] ?? null) === 'STREAMING' && $this->https($link['url'] ?? null))
            ->map(fn ($link) => ['site' => $link['site'], 'url' => $this->https($link['url'])])
            ->values()
            ->all();
    }

    private function https(?string $url): ?string
    {
        $url = preg_replace('/^http:/i', 'https:', $url ?? '');

        return Str::isUrl($url, ['https']) && strlen($url) <= 255 ? $url : null;
    }
}
