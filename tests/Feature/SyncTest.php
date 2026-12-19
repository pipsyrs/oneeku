<?php

namespace Tests\Feature;

use App\Livewire\Dash\EpisodeManager;
use App\Livewire\Dash\SyncEpisodes;
use App\Models\Anime;
use App\Models\User;
use App\Services\AnimeImporter;
use App\Services\EpisodeImporter;
use App\Services\YoutubeClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SyncTest extends TestCase
{
    use RefreshDatabase;

    private const MUSE = 'UCGbshtvS9t-8CW11W7TooQg';

    public function test_import_keeps_dashboard_edits(): void
    {
        $media = ['id' => 1, 'title' => ['romaji' => 'Cowboy Bebop'], 'description' => 'Space<br><b>cowboys</b>', 'genres' => ['Action'], 'format' => 'TV',
            'externalLinks' => [['site' => 'X', 'url' => 'javascript:alert(1)', 'type' => 'STREAMING'], ['site' => 'Netflix', 'url' => 'http://netflix.com/1', 'type' => 'STREAMING']]];
        $importer = app(AnimeImporter::class);

        $anime = $importer->import([$media])->first();
        $this->assertSame("Space\n\ncowboys", $anime->synopsis);
        $this->assertSame([['site' => 'Netflix', 'url' => 'https://netflix.com/1']], $anime->streaming_links);

        $anime->update(['synopsis' => 'Disunting', 'is_published' => false]);
        $importer->import([['averageScore' => 90] + $media]);
        $anime->refresh();

        $this->assertSame(['Disunting', false, 90], [$anime->synopsis, $anime->is_published, $anime->anilist_score]);
        $this->assertSame(1, Anime::count());
    }

    /** @return array<string, array{string, ?int}> */
    public static function titles(): array
    {
        return [
            'muse' => ['Frieren - Episode 05 [English Sub]', 5],
            'ani-one' => ['《咒術迴戰》#12 (繁中字幕)', 12],
            'range' => ['【Special Premiere】Frieren - Episode 01～04 [English Sub]', null],
            'highlight' => ['#tanmoshi S2 #highlight pletak', null],
            'trailer' => ['Frieren PV 2', null],
        ];
    }

    #[DataProvider('titles')]
    public function test_episode_number_from_title(string $title, ?int $expected): void
    {
        $this->assertSame($expected, EpisodeImporter::episodeNumber($title));
    }

    public function test_youtube_ids(): void
    {
        $this->assertSame('7JUTF_faWKE', YoutubeClient::videoId('https://www.youtube.com/watch?app=desktop&v=7JUTF_faWKE&t=1'));
        $this->assertNull(YoutubeClient::videoId('https://evil.test/watch?v=7JUTF_faWKE'));
        $this->assertSame('PLwLSw1_eDZl1', YoutubeClient::playlistId('https://youtube.com/playlist?list=PLwLSw1_eDZl1&si=abc'));
    }

    private const PLAYLIST = 'PLwLSw1_eDZl1';

    /** @param array<string, string|array{string, string}> $videos id => title, or [title, channel id] */
    private function fakeFeed(array $videos, int $status = 200): void
    {
        $entries = '';
        foreach ($videos as $id => $video) {
            [$title, $channel] = (array) $video + [1 => self::MUSE];
            $entries .= "<entry><yt:videoId>{$id}</yt:videoId><yt:channelId>{$channel}</yt:channelId><title>{$title}</title><author><name>Muse</name></author></entry>";
        }

        Http::swap(new Factory);
        Http::fake(['www.youtube.com/*' => Http::response('<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">'.$entries.'</feed>', $status)]);
    }

    private function anime(string $title = 'Show'): Anime
    {
        return Anime::factory()->create(['title' => $title, 'streaming_links' => [['site' => 'YouTube', 'url' => 'https://youtube.com/playlist?list='.self::PLAYLIST]]]);
    }

    /** @return array<int, string> number => video id */
    private function sources(Anime $anime): array
    {
        return $anime->episodes()->pluck('source', 'number')->all();
    }

    public function test_sync_ignores_other_channels_and_wrong_seasons(): void
    {
        $this->fakeFeed([
            'aaaaaaaaaaa' => 'Show - Episode 01',
            'bbbbbbbbbbb' => ['Show - Episode 02', 'UCsomeoneelse'],
            'ccccccccccc' => 'Show - Episode 99',
        ]);
        $first = $this->anime();
        $second = $this->anime('Show 2nd Season');
        $importer = app(EpisodeImporter::class);

        $this->assertSame(0, $importer->sync($second)->added);
        $this->assertSame(1, $importer->sync($first)->added);
        $this->assertFalse($importer->sync($first)->hasChanges());
        $this->assertSame([1 => 'aaaaaaaaaaa'], $this->sources($first));
    }

    public function test_sync_adds_updates_and_deletes_but_keeps_manual_episodes(): void
    {
        $anime = $this->anime();
        $importer = app(EpisodeImporter::class);
        $this->fakeFeed(['aaaaaaaaaaa' => 'Show - Episode 01', 'bbbbbbbbbbb' => 'Show - Episode 02', 'ccccccccccc' => 'Show - Episode 03']);
        $importer->sync($anime);
        $anime->episodes()->create(['number' => 7, 'provider' => 'youtube', 'source' => 'manual77777']);

        // 1 stays, 2 was uploaded again, 3 is gone, 4 is new.
        $this->fakeFeed(['aaaaaaaaaaa' => 'Show - Episode 01', 'BBBBBBBBBBB' => 'Show - Episode 02', 'ddddddddddd' => 'Show - Episode 04']);
        $result = $importer->sync($anime);

        $this->assertSame([1, 1, 1, 0], [$result->added, $result->updated, $result->deleted, $result->failed]);
        $this->assertSame([1 => 'aaaaaaaaaaa', 2 => 'BBBBBBBBBBB', 4 => 'ddddddddddd', 7 => 'manual77777'], $this->sources($anime));
    }

    public function test_sync_never_deletes_when_the_playlist_is_not_fully_known(): void
    {
        $anime = $this->anime();
        $importer = app(EpisodeImporter::class);
        $this->fakeFeed(['aaaaaaaaaaa' => 'Show - Episode 01']);
        $importer->sync($anime);

        $full = [];
        foreach (range(2, 16) as $i) {
            $full[sprintf('video%06d', $i)] = "Other clip {$i}";
        }
        $this->fakeFeed($full); // 15 entries: the feed may be cut off
        $this->assertSame(0, $importer->sync($anime)->deleted);

        $this->fakeFeed([]);
        $this->assertSame(0, $importer->sync($anime)->deleted);

        $this->fakeFeed([], 404);
        $this->assertSame([0, 1], [$importer->sync($anime)->deleted, $importer->sync($anime)->failed]);
        $this->assertCount(1, $this->sources($anime));
    }

    public function test_episodes_from_before_this_feature_are_adopted_unless_customised(): void
    {
        $anime = $this->anime();
        $anime->episodes()->create(['number' => 1, 'provider' => 'youtube', 'source' => 'aaaaaaaaaaa', 'credit' => 'Muse']);
        $anime->episodes()->create(['number' => 2, 'provider' => 'youtube', 'source' => 'bbbbbbbbbbb', 'credit' => 'Muse', 'title' => 'Judul sendiri']);
        $this->fakeFeed(['aaaaaaaaaaa' => 'Show - Episode 01', 'bbbbbbbbbbb' => 'Show - Episode 02']);

        $this->assertFalse(app(EpisodeImporter::class)->sync($anime)->hasChanges());
        $this->assertSame([1 => self::PLAYLIST, 2 => null], $anime->episodes()->pluck('playlist_id', 'number')->all());
    }

    public function test_pasted_playlists_are_followed_by_later_syncs(): void
    {
        $anime = Anime::factory()->create();
        $importer = app(EpisodeImporter::class);
        $this->fakeFeed(['aaaaaaaaaaa' => ['Show - Episode 01', 'UCanyone']]);
        $importer->syncPlaylist($anime, self::PLAYLIST);
        $this->assertTrue(Anime::syncable()->get()->contains($anime));

        $this->fakeFeed(['aaaaaaaaaaa' => ['Show - Episode 01', 'UCanyone'], 'bbbbbbbbbbb' => ['Show - Episode 02', 'UCanyone']]);
        $this->assertSame(1, $importer->sync($anime)->added);
    }

    public function test_api_pages_are_joined_and_private_videos_are_dropped(): void
    {
        config(['oneeku.youtube.key' => 'test-key']);
        $item = fn ($id, $title, $owner = self::MUSE) => ['snippet' => ['title' => $title, 'resourceId' => ['videoId' => $id], 'videoOwnerChannelId' => $owner, 'videoOwnerChannelTitle' => 'Muse']];
        Http::fakeSequence('www.googleapis.com/*')
            ->push(['items' => [$item('aaaaaaaaaaa', 'Show - Episode 01')], 'nextPageToken' => 'x'])
            ->push(['items' => [$item('bbbbbbbbbbb', 'Private video', null), $item('ccccccccccc', 'Show - Episode 03')]]);

        $anime = $this->anime();
        $this->assertSame(2, app(EpisodeImporter::class)->sync($anime)->added);
        $this->assertSame([1 => 'aaaaaaaaaaa', 3 => 'ccccccccccc'], $this->sources($anime));
        Http::assertSent(fn ($request) => $request->hasHeader('X-Goog-Api-Key', 'test-key') && ! str_contains($request->url(), 'test-key'));
    }

    public function test_rejected_key_stops_the_whole_sync_with_a_clear_message(): void
    {
        config(['oneeku.youtube.key' => 'test-key']);
        Http::fake(['www.googleapis.com/*' => Http::response(['error' => ['errors' => [['reason' => 'quotaExceeded']]]], 403)]);
        $this->anime();
        $this->anime();

        Livewire::actingAs(User::factory()->create()->refresh())->test(SyncEpisodes::class)
            ->call('start')->assertDispatched('sync-next')
            ->call('next')->assertSee('Kuota harian YouTube API habis')->assertSet('queue', []);
        Http::assertSentCount(1);
    }

    public function test_sync_buttons(): void
    {
        $this->fakeFeed(['aaaaaaaaaaa' => 'Show - Episode 01']);
        $anime = $this->anime();
        $admin = User::factory()->create()->refresh();

        Livewire::actingAs($admin)->test(SyncEpisodes::class)->call('start')->call('next')
            ->assertSee('Selesai.')->assertSee('1 episode ditambahkan, 0 diperbarui, 0 dihapus.');

        $manager = Livewire::actingAs($admin)->test(EpisodeManager::class, ['anime' => $anime])
            ->call('sync')->assertDispatched('notice', message: 'Tidak ada perubahan episode.');

        // An edit by hand takes the episode out of the sync.
        $manager->call('edit', $anime->episodes()->sole()->id)->set('title', 'Awal')->call('save')->assertHasNoErrors();
        $this->assertNull($anime->episodes()->sole()->playlist_id);
        $this->fakeFeed(['bbbbbbbbbbb' => 'Show - Episode 02']);
        $manager->call('sync');
        $this->assertSame([1 => 'aaaaaaaaaaa', 2 => 'bbbbbbbbbbb'], $this->sources($anime));
    }
}
