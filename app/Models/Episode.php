<?php

namespace App\Models;

use App\Enums\VideoProvider;
use Database\Factories\EpisodeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Episode extends Model
{
    /** @use HasFactory<EpisodeFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['number', 'title', 'provider', 'source', 'credit', 'playlist_id'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'provider' => VideoProvider::class,
        ];
    }

    public function anime(): BelongsTo
    {
        return $this->belongsTo(Anime::class);
    }

    public function thumbnailUrl(): ?string
    {
        return $this->provider === VideoProvider::Youtube
            ? "https://i.ytimg.com/vi/{$this->source}/mqdefault.jpg"
            : null;
    }

    public function embedUrl(): string
    {
        return $this->provider === VideoProvider::Youtube
            ? "https://www.youtube-nocookie.com/embed/{$this->source}?rel=0"
            : $this->source;
    }
}
