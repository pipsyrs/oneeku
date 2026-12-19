<?php

namespace App\Livewire\Dash;

use App\Enums\VideoProvider;
use App\Livewire\Concerns\CallsExternalServices;
use App\Models\Anime;
use App\Models\Episode;
use App\Services\EpisodeImporter;
use App\Services\SyncResult;
use App\Services\YoutubeClient;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EpisodeManager extends Component
{
    use CallsExternalServices;

    #[Locked]
    public Anime $anime;

    /** null: form closed, '': new episode, otherwise the id being edited. */
    #[Locked]
    public ?string $editing = null;

    public string $playlist = '';

    public string $number = '';

    public string $title = '';

    public string $provider = 'youtube';

    public string $source = '';

    public string $credit = '';

    public function mount(): void
    {
        Gate::authorize('update', $this->anime);
    }

    public function create(): void
    {
        Gate::authorize('create', Episode::class);
        $this->close();
        $this->editing = '';
        $this->number = (string) (($this->anime->episodes()->max('number') ?? 0) + 1);
    }

    public function edit(string $id): void
    {
        $episode = $this->anime->episodes()->findOrFail($id);
        Gate::authorize('update', $episode);
        $this->close();

        $this->editing = $episode->id;
        $this->number = (string) $episode->number;
        $this->title = (string) $episode->title;
        $this->provider = $episode->provider->value;
        $this->source = $episode->source;
        $this->credit = (string) $episode->credit;
    }

    public function close(): void
    {
        $this->resetValidation();
        $this->resetExcept('anime', 'playlist');
    }

    public function save(): void
    {
        $episode = $this->editing ? $this->anime->episodes()->findOrFail($this->editing) : null;
        $episode ? Gate::authorize('update', $episode) : Gate::authorize('create', Episode::class);

        // Store only the video id, whatever kind of YouTube link was pasted.
        if ($this->provider === VideoProvider::Youtube->value) {
            $this->source = YoutubeClient::videoId($this->source) ?? $this->source;
        }

        $data = $this->validate([
            'number' => ['required', 'integer', 'between:1,9999', Rule::unique('episodes')->where('anime_id', $this->anime->id)->ignore($episode)],
            'title' => ['nullable', 'string', 'max:255'],
            'provider' => ['required', Rule::enum(VideoProvider::class)],
            'source' => ['required', 'string', 'max:500', $this->validSource(...)],
            'credit' => ['nullable', 'string', 'max:255'],
        ], ['number.unique' => 'Nomor episode ini sudah ada.']);

        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);
        $episode ??= $this->anime->episodes()->make();
        $isNew = ! $episode->exists;
        $episode->fill($data);

        // Once edited by hand, a sync must not overwrite or delete it.
        if ($episode->isDirty()) {
            $episode->playlist_id = null;
        }

        $episode->save();

        $this->close();
        $this->dispatch('notice', message: $isNew ? 'Episode ditambahkan.' : 'Episode disimpan.');
    }

    public function delete(string $id): void
    {
        $episode = $this->anime->episodes()->findOrFail($id);
        Gate::authorize('delete', $episode);
        $episode->delete();

        $this->close();
        $this->dispatch('notice', message: 'Episode dihapus.');
    }

    /** Match the episodes with every playlist of this title. */
    public function sync(EpisodeImporter $importer): void
    {
        Gate::authorize('sync', Episode::class);
        $this->close();
        $this->notify($this->external('sync', fn () => $importer->sync($this->anime)));
    }

    /** Follow one extra playlist; later syncs keep it up to date. */
    public function import(EpisodeImporter $importer): void
    {
        Gate::authorize('sync', Episode::class);
        $this->validate(['playlist' => ['required', 'string', 'max:300']]);

        if (! $id = YoutubeClient::playlistId($this->playlist)) {
            $this->addError('playlist', 'Tempel URL playlist YouTube yang lengkap, misalnya https://www.youtube.com/playlist?list=PL…');

            return;
        }

        $this->notify($this->external('playlist', fn () => $importer->syncPlaylist($this->anime, $id)));
        $this->reset('playlist');
    }

    private function notify(SyncResult $result): void
    {
        $this->dispatch('notice', message: $result->summary());
    }

    private function validSource(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->provider === VideoProvider::Youtube->value) {
            preg_match('/^[\w-]{11}$/', $value) || $fail('Tempel URL video YouTube yang lengkap.');
        } elseif (! preg_match('~^https://[^\s/]+/[^\s?#]+\.(mp4|webm)(\?[^\s#]*)?$~i', $value)) {
            $fail('Gunakan URL https yang berakhiran .mp4 atau .webm.');
        }
    }

    public function render(): View
    {
        return view('livewire.dash.episode-manager', ['episodes' => $this->anime->episodes()->get()]);
    }
}
