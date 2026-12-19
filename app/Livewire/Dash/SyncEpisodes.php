<?php

namespace App\Livewire\Dash;

use App\Models\Anime;
use App\Models\Episode;
use App\Services\EpisodeImporter;
use App\Services\SyncResult;
use App\Services\YoutubeKeyRejected;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Syncs every title in short requests, so no queue worker is needed and progress is visible. */
class SyncEpisodes extends Component
{
    private const SECONDS_PER_REQUEST = 3;

    /** @var list<string> ids still to do */
    #[Locked]
    public array $queue = [];

    #[Locked]
    public int $total = 0;

    /** @var array{added: int, updated: int, deleted: int, failed: int} */
    #[Locked]
    public array $counts = ['added' => 0, 'updated' => 0, 'deleted' => 0, 'failed' => 0];

    #[Locked]
    public ?string $message = null;

    #[Locked]
    public bool $isError = false;

    public function start(): void
    {
        Gate::authorize('sync', Episode::class);
        $this->reset();

        if (! RateLimiter::attempt('sync-all:'.auth()->id(), 5, fn () => true, 600)) {
            $this->stop('Sudah lima kali dalam sepuluh menit. Tunggu sebentar, lalu coba lagi.', isError: true);

            return;
        }

        $this->queue = Anime::syncable()->pluck('id')->all();
        $this->total = count($this->queue);
        $this->total ? $this->dispatch('sync-next')->self() : $this->stop('Belum ada anime yang punya playlist YouTube.');
    }

    #[On('sync-next')]
    public function next(EpisodeImporter $importer): void
    {
        Gate::authorize('sync', Episode::class);

        if (! $this->queue) {
            return;
        }

        $result = new SyncResult(...$this->counts);
        $deadline = microtime(true) + self::SECONDS_PER_REQUEST;

        try {
            while ($this->queue && microtime(true) < $deadline) {
                // A title can be deleted while the sync runs.
                if ($anime = Anime::find(array_shift($this->queue))) {
                    $result = $result->merge($importer->sync($anime));
                }
            }
        } catch (YoutubeKeyRejected $e) {
            $this->counts = get_object_vars($result);
            $this->stop($e->getMessage(), isError: true);

            return;
        }

        $this->counts = get_object_vars($result);
        $this->queue ? $this->dispatch('sync-next')->self() : $this->stop('Selesai.');
    }

    public function cancel(): void
    {
        $this->stop('Dihentikan.');
    }

    private function stop(string $message, bool $isError = false): void
    {
        $this->queue = [];
        $this->message = $message;
        $this->isError = $isError;
    }

    public function render(): View
    {
        return view('livewire.dash.sync-episodes', [
            'done' => $this->total - count($this->queue),
            'summary' => (new SyncResult(...$this->counts))->summary(),
        ]);
    }
}
