<?php

namespace App\Livewire\Dash;

use App\Models\Anime;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EditAnime extends Component
{
    #[Locked]
    public Anime $anime;

    public ?string $synopsis = null;

    public ?string $imdb_id = null;

    public bool $is_published = true;

    public bool $is_featured = false;

    public function mount(): void
    {
        Gate::authorize('update', $this->anime);
        $this->fill($this->anime->only('synopsis', 'imdb_id', 'is_published', 'is_featured'));
    }

    public function save(): void
    {
        Gate::authorize('update', $this->anime);
        $this->imdb_id = trim((string) $this->imdb_id) ?: null;

        $this->anime->fill($this->validate([
            'synopsis' => ['nullable', 'string', 'max:10000'],
            'imdb_id' => ['nullable', 'string', 'regex:/^tt\d{7,10}$/'],
            'is_published' => ['boolean'],
            'is_featured' => ['boolean'],
        ], ['imdb_id.regex' => 'ID IMDb diawali "tt" lalu angka, misalnya tt22248376.']));

        // A different IMDb id makes the stored rating wrong until the next sync.
        if ($this->anime->isDirty('imdb_id')) {
            $this->anime->fill(['imdb_rating' => null, 'imdb_votes' => null, 'imdb_checked_at' => now()]);
        }

        $this->anime->save();
        $this->dispatch('notice', message: 'Perubahan disimpan.');
    }

    public function delete(): void
    {
        Gate::authorize('delete', $this->anime);
        $this->anime->delete();

        session()->flash('status', 'Anime dihapus.');
        $this->redirectRoute('dash.anime.index');
    }

    public function render(): View
    {
        return view('livewire.dash.edit-anime')->title($this->anime->title);
    }
}
