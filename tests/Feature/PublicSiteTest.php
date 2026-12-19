<?php

namespace Tests\Feature;

use App\Livewire\BrowseAnime;
use App\Models\Anime;
use App\Models\Episode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_pages_render_empty_and_filled(): void
    {
        $this->get('/')->assertOk()->assertSee('Katalog masih kosong');

        $anime = Anime::factory()->create(['cover_url' => 'https://s4.anilist.co/x.jpg', 'imdb_rating' => 8.9, 'imdb_votes' => 20000, 'imdb_id' => 'tt22248376', 'next_airing_at' => now()->addMinute(), 'next_airing_episode' => 3]);
        Episode::factory()->for($anime)->create();

        foreach (['/', '/anime', '/jadwal', "/anime/{$anime->slug}", "/anime/{$anime->slug}/episode/1"] as $url) {
            $this->get($url)->assertOk()->assertSee($anime->title);
        }
        $this->get('/daftarku')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertSee("/anime/{$anime->slug}");
        $this->get("/anime/{$anime->slug}/episode/2")->assertNotFound();
    }

    public function test_every_model_key_is_a_uuid(): void
    {
        $episode = Episode::factory()->create();

        $this->assertTrue(Str::isUuid($episode->id));
        $this->assertTrue(Str::isUuid($episode->anime_id));
    }

    public function test_hidden_anime_looks_missing(): void
    {
        $anime = Anime::factory()->create(['is_published' => false]);
        Episode::factory()->for($anime)->create();

        $this->get("/anime/{$anime->slug}")->assertNotFound();
        $this->get("/anime/{$anime->slug}/episode/1")->assertNotFound();
        $this->get('/anime')->assertDontSee($anime->title);
        $this->get('/sitemap.xml')->assertDontSee($anime->slug);
    }

    public function test_filters(): void
    {
        $match = Anime::factory()->create(['title' => 'Sousou no Frieren', 'season_year' => 2023]);
        $other = Anime::factory()->create(['title' => 'Bocchi the Rock', 'season_year' => 2022]);

        $this->get('/anime?q=frieren')->assertSee($match->title)->assertDontSee($other->title);
        $this->get('/anime?q=%25')->assertDontSee($match->title);
        $this->get('/anime?tahun=2022')->assertSee($other->title)->assertDontSee($match->title);

        // Unknown values are ignored instead of reaching the query.
        $this->get('/anime?urut=password&tahun=abc&format[]=x&page=-5')->assertOk()->assertSee($match->title);
        Livewire::test(BrowseAnime::class)->set('q', 'bocchi')->assertSee($other->title)->assertDontSee($match->title)
            ->call('clear')->assertSee($match->title);
    }

    public function test_only_plain_lists_are_indexed(): void
    {
        $this->get('/anime')->assertDontSee('name="robots"', false)->assertSee('rel="canonical"', false);
        $this->get('/anime?q=x')->assertSee('noindex, follow');
    }

    public function test_synopsis_cannot_break_out_of_the_page(): void
    {
        $anime = Anime::factory()->create(['synopsis' => '</script><script>alert(1)</script>']);

        $this->get("/anime/{$anime->slug}")->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_dashboard_stays_out_of_search_engines(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringNotContainsString('oneeku-dash', $robots);
        $this->get('/admin')->assertNotFound();
        $this->get('/oneeku-dash/masuk')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->get('/oneeku-dash')->assertRedirect('/oneeku-dash/masuk')->assertHeader('X-Robots-Tag');

        foreach (['/', '/anime', '/sitemap.xml'] as $url) {
            $this->get($url)->assertDontSee('oneeku-dash');
        }
    }
}
