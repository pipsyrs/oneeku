<?php

namespace App\Models;

use App\Enums\AnimeFormat;
use App\Enums\AnimeStatus;
use App\Enums\Season;
use Database\Factories\AnimeFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Anime extends Model
{
    /** @use HasFactory<AnimeFactory> */
    use HasFactory, HasUuids;

    /** Sort keys accepted from the query string. */
    public const SORTS = [
        'populer' => ['popularity', 'Paling populer'],
        'imdb' => ['imdb_rating', 'Rating IMDb'],
        'terbaru' => ['season_year', 'Paling baru'],
    ];

    /** Columns needed to render a poster card. */
    public const CARD_COLUMNS = [
        'id', 'slug', 'title', 'cover_url', 'color', 'format', 'season_year', 'imdb_rating', 'next_airing_at', 'next_airing_episode',
    ];

    private const INK = '#1c1b45';

    protected $guarded = ['id'];

    protected $attributes = ['is_published' => true, 'is_featured' => false];

    protected function casts(): array
    {
        return [
            'format' => AnimeFormat::class,
            'status' => AnimeStatus::class,
            'season' => Season::class,
            'streaming_links' => 'array',
            'imdb_rating' => 'decimal:1',
            'next_airing_at' => 'datetime',
            'synced_at' => 'datetime',
            'imdb_checked_at' => 'datetime',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class)->orderBy('name');
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('number');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $q) => $q->whereAny(
            ['title', 'title_english', 'title_native'],
            'like',
            '%'.addcslashes($term, '%_\\').'%',
        ));
    }

    /** @param array<string, mixed> $filters validated filters */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->search($filters['q'] ?? null)
            ->when($filters['genre'] ?? null, fn (Builder $q, $slug) => $q->whereHas('genres', fn ($g) => $g->where('slug', $slug)))
            ->when($filters['format'] ?? null, fn (Builder $q, $v) => $q->where('format', $v))
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($filters['tahun'] ?? null, fn (Builder $q, $v) => $q->where('season_year', $v))
            ->when($filters['tonton'] ?? false, fn (Builder $q) => $q->has('episodes'))
            ->orderByDesc(self::SORTS[$filters['urut'] ?? 'populer'][0])
            ->orderBy('id');
    }

    /** Titles with a playlist to follow, oldest first so a playlist shared by several seasons goes to the first one. */
    #[Scope]
    protected function syncable(Builder $query): void
    {
        $query
            ->where(fn (Builder $q) => $q
                ->where('streaming_links', 'like', '%playlist%')
                ->orWhereHas('episodes', fn ($episodes) => $episodes->whereNotNull('playlist_id')))
            ->orderBy('season_year')
            ->orderBy('anilist_id');
    }

    public function accent(): string
    {
        return $this->color ?? '#5457c8';
    }

    /** Ink or white, whichever has the higher contrast on the accent color. */
    public function onAccent(): string
    {
        $accent = self::luminance($this->accent());

        return 1.05 / ($accent + 0.05) >= ($accent + 0.05) / (self::luminance(self::INK) + 0.05) ? '#ffffff' : self::INK;
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    public function seasonLabel(): ?string
    {
        return $this->season_year ? trim($this->season?->label().' '.$this->season_year) : null;
    }
}
