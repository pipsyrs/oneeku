<?php

namespace App\Livewire\Dash;

use App\Models\Anime;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Anime')]
class AnimeTable extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $tampil = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'tampil'], true)) {
            $this->resetPage();
        }
    }

    public function togglePublished(string $id): void
    {
        $anime = Anime::findOrFail($id);
        Gate::authorize('update', $anime);
        $anime->update(['is_published' => ! $anime->is_published]);
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Anime::class);

        $query = Anime::search(mb_substr($this->q, 0, 100))->withCount('episodes')->orderByDesc('popularity')->orderBy('id');

        match ($this->tampil) {
            'tanpa-episode' => $query->doesntHave('episodes'),
            'tersembunyi' => $query->where('is_published', false),
            'unggulan' => $query->where('is_featured', true),
            default => null,
        };

        return view('livewire.dash.anime-table', [
            'animes' => $query->paginate(25)->withPath(route('dash.anime.index'))->appends(array_filter($this->only('q', 'tampil'))),
        ]);
    }
}
