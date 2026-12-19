<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Services\AnimeImporter;
use App\Services\EpisodeImporter;
use App\Services\YoutubeClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

    public function test_official_import_ignores_other_channels_and_wrong_seasons(): void
    {
        $entry = fn ($id, $title, $channel) => "<entry><yt:videoId>{$id}</yt:videoId><yt:channelId>{$channel}</yt:channelId><title>{$title}</title><author><name>Muse</name></author></entry>";
        Http::fake(['www.youtube.com/*' => Http::response('<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">'
            .$entry('aaaaaaaaaaa', 'Show - Episode 01', self::MUSE)
            .$entry('bbbbbbbbbbb', 'Show - Episode 02', 'UCsomeoneelse')
            .$entry('ccccccccccc', 'Show - Episode 99', self::MUSE)
            .'</feed>')]);

        $links = ['streaming_links' => [['site' => 'YouTube', 'url' => 'https://youtube.com/playlist?list=PLwLSw1_eDZl1']]];
        $first = Anime::factory()->create(['title' => 'Show'] + $links);
        $second = Anime::factory()->create(['title' => 'Show 2nd Season'] + $links);
        $importer = app(EpisodeImporter::class);

        $this->assertSame(0, $importer->importOfficial($second));
        $this->assertSame(1, $importer->importOfficial($first));
        $this->assertSame(0, $importer->importOfficial($first));
        $this->assertSame('aaaaaaaaaaa', $first->episodes()->sole()->source);
    }
}
