<?php

namespace App\Livewire\Dash;

use App\Livewire\Concerns\CallsExternalServices;
use App\Models\Anime;
use App\Services\AniListClient;
use App\Services\AnimeImporter;
use App\Services\ImdbRatings;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('Tambah anime')]
class AddAnime extends Component
{
    use CallsExternalServices;

    #[Validate(['required', 'string', 'max:100'])]
    public string $q = '';

    /** @var list<array{id: int, title: ?string, cover: ?string, format: ?string, year: ?int}>|null */
    #[Locked]
    public ?array $results = null;

    public function mount(): void
    {
        Gate::authorize('create', Anime::class);
    }

    public function search(AniListClient $client): void
    {
        Gate::authorize('create', Anime::class);
        $this->validate();

        $this->results = array_map(fn (array $item) => [
            'id' => $item['id'],
            'title' => $item['title']['romaji'] ?? $item['title']['native'] ?? null,
            'cover' => $item['coverImage']['extraLarge'] ?? null,
            'format' => $item['format'] ?? null,
            'year' => $item['seasonYear'] ?? null,
        ], $this->external('q', fn () => $client->media(['search' => $this->q, 'perPage' => 12])));
    }

    public function add(int $anilistId, AniListClient $client, AnimeImporter $importer, ImdbRatings $imdb): void
    {
        Gate::authorize('create', Anime::class);

        $anime = $this->external('q', fn () => $importer->import($client->media(['ids' => [$anilistId]]))->first());
        abort_unless($anime !== null, 404);

        // The title is usable without a rating; the daily sync retries it.
        rescue(function () use ($imdb) {
            $imdb->resolveIds();
            $imdb->updateRatings();
        });

        session()->flash('status', 'Anime ditambahkan.');
        $this->redirectRoute('dash.anime.edit', $anime);
    }

    public function render(): View
    {
        return view('livewire.dash.add-anime', [
            'owned' => Anime::whereIn('anilist_id', array_column($this->results ?? [], 'id'))->pluck('id', 'anilist_id'),
        ]);
    }
}
