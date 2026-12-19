<?php

namespace App\Console\Commands;

use App\Enums\AnimeStatus;
use App\Models\Anime;
use App\Services\EpisodeImporter;
use App\Services\EpisodeSyncSchedule;
use App\Services\SyncResult;
use App\Services\YoutubeKeyRejected;
use Illuminate\Console\Command;

class SyncEpisodes extends Command
{
    protected $signature = 'episodes:sync {--all : Periksa juga anime tamat yang sudah punya episode} {--scheduled : Dipanggil penjadwal; hasilnya tampil di halaman Pengaturan}';

    protected $description = 'Samakan episode dengan playlist YouTube (tambah, perbarui, hapus)';

    public function handle(EpisodeImporter $importer): int
    {
        $this->option('scheduled') && EpisodeSyncSchedule::markStarted();
        $total = new SyncResult;

        $animes = Anime::syncable()
            ->unless($this->option('all'), fn ($q) => $q->where(
                fn ($q) => $q->where('status', AnimeStatus::Releasing)->orDoesntHave('episodes'),
            ))
            ->get();

        foreach ($animes as $anime) {
            try {
                $result = $importer->sync($anime);
            } catch (YoutubeKeyRejected $e) {
                $this->components->error($e->getMessage());
                $this->option('scheduled') && EpisodeSyncSchedule::markFinished($e->getMessage(), ok: false);

                return self::FAILURE;
            }

            if ($result->hasChanges() || $result->failed) {
                $this->components->twoColumnDetail($anime->title, $result->summary());
            }

            $total = $total->merge($result);
        }

        $this->components->info($total->summary());
        $this->option('scheduled') && EpisodeSyncSchedule::markFinished($total->summary(), ok: true);

        return self::SUCCESS;
    }
}
