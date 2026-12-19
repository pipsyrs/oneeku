<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Dash\AddAnime;
use App\Livewire\Dash\AnimeTable;
use App\Livewire\Dash\EditAnime;
use App\Livewire\Dash\EditProfile;
use App\Livewire\Dash\EpisodeManager;
use App\Livewire\Dash\UserManager;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        $this->admin = User::factory()->create()->refresh();
        $this->superadmin = User::factory()->superadmin()->create()->refresh();
    }

    public function test_login_and_throttle(): void
    {
        $this->post('/oneeku-dash/masuk', ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect('/oneeku-dash');
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/oneeku-dash/keluar');
        $this->assertGuest();

        foreach (range(1, 4) as $_) {
            $this->post('/oneeku-dash/masuk', ['email' => $this->admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/oneeku-dash/masuk', ['email' => $this->admin->email, 'password' => 'password'])->assertTooManyRequests();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $anime = Anime::factory()->create();

        foreach (['', '/anime', '/anime/tambah', "/anime/{$anime->id}", '/pengguna', '/pengaturan', '/profil'] as $path) {
            $this->get("/oneeku-dash{$path}")->assertRedirect('/oneeku-dash/masuk');
        }
    }

    public function test_disabled_account_is_signed_out(): void
    {
        $this->actingAs($this->admin)->get('/oneeku-dash')->assertOk();
        $this->admin->update(['is_active' => false]);
        $this->get('/oneeku-dash')->assertRedirect('/oneeku-dash/masuk');
        $this->assertGuest();
        $this->post('/oneeku-dash/masuk', ['email' => $this->admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_both_roles_share_the_anime_resource_but_only_superadmin_deletes(): void
    {
        $anime = Anime::factory()->create();
        Episode::factory()->for($anime)->create();

        foreach ([$this->admin, $this->superadmin] as $user) {
            $this->flushSession(); // auth.session ties a session to one password hash
            $this->actingAs($user);
            foreach (['', '/anime', '/anime/tambah', "/anime/{$anime->id}", '/profil'] as $path) {
                $this->get("/oneeku-dash{$path}")->assertOk();
            }
            Livewire::test(EditAnime::class, ['anime' => $anime])->set('synopsis', $user->name)->call('save')->assertHasNoErrors()->assertDispatched('notice');
            $this->assertSame($user->name, $anime->fresh()->synopsis);
        }

        Livewire::actingAs($this->admin)->test(EditAnime::class, ['anime' => $anime])->assertDontSee('Hapus anime')->call('delete')->assertForbidden();
        $this->assertModelExists($anime);
        Livewire::actingAs($this->superadmin)->test(EditAnime::class, ['anime' => $anime])->call('delete')->assertRedirect('/oneeku-dash/anime');
        $this->assertModelMissing($anime);
        $this->assertDatabaseEmpty('episodes');
    }

    public function test_anime_table_filters_and_toggles(): void
    {
        $shown = Anime::factory()->create();
        $hidden = Anime::factory()->create(['is_published' => false]);

        Livewire::actingAs($this->admin)->test(AnimeTable::class)
            ->assertSee([$shown->title, $hidden->title])
            ->set('tampil', 'tersembunyi')->assertSee($hidden->title)->assertDontSee($shown->title)
            ->call('togglePublished', $hidden->id)->assertDontSee($hidden->title);
        $this->assertTrue($hidden->fresh()->is_published);
    }

    public function test_admin_cannot_reach_user_management(): void
    {
        $this->actingAs($this->admin)->get('/oneeku-dash/pengguna')->assertForbidden();
        $this->get('/oneeku-dash')->assertDontSee('Pengguna');
        Livewire::test(UserManager::class)->assertForbidden();
    }

    public function test_access_is_checked_on_every_action_not_only_on_page_load(): void
    {
        $page = Livewire::actingAs($this->superadmin)->test(UserManager::class)->call('create');
        $this->superadmin->update(['role' => Role::Admin]);

        $page->set('name', 'X')->assertForbidden();
    }

    public function test_superadmin_manages_users(): void
    {
        $page = Livewire::actingAs($this->superadmin)->test(UserManager::class)->call('create')
            ->set(['name' => 'Baru', 'email' => 'baru@example.com', 'password' => 'short', 'role' => 'superadmin'])
            ->call('save')->assertHasErrors('password')
            ->set('password', 'a-long-password')->set('role', 'root')->call('save')->assertHasErrors('role')
            ->set('role', 'superadmin')->call('save')->assertHasNoErrors()->assertSet('editing', null)->assertSet('password', '');

        $user = User::firstWhere('email', 'baru@example.com');
        $this->assertSame(Role::Superadmin, $user->role);
        $hash = $user->password;

        $page->call('edit', $user->id)->assertSet('password', '')->set(['role' => 'admin', 'is_active' => false])->call('save')->assertHasNoErrors();
        $user->refresh();
        $this->assertSame([Role::Admin, false, $hash], [$user->role, $user->is_active, $user->password]);

        $page->call('delete', $user->id);
        $this->assertModelMissing($user);
    }

    public function test_superadmin_cannot_lock_themselves_out(): void
    {
        $page = Livewire::actingAs($this->superadmin)->test(UserManager::class)->call('edit', $this->superadmin->id)
            ->set(['name' => 'Saya', 'role' => 'admin', 'is_active' => false])->call('save')->assertHasNoErrors();

        $fresh = $this->superadmin->fresh();
        $this->assertSame(['Saya', Role::Superadmin, true], [$fresh->name, $fresh->role, $fresh->is_active]);
        $page->call('delete', $this->superadmin->id)->assertForbidden();
    }

    public function test_locked_ids_cannot_be_swapped_by_the_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($this->superadmin)->test(UserManager::class)->set('editing', $this->admin->id);
    }

    public function test_password_change_needs_the_current_password(): void
    {
        Livewire::actingAs($this->admin)->test(EditProfile::class)
            ->set(['name' => 'Baru', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password'])
            ->call('save')->assertHasErrors('current_password')
            ->set('current_password', 'password')->call('save')->assertHasNoErrors();

        $this->assertTrue(password_verify('a-long-password', $this->admin->fresh()->password));
    }

    public function test_episode_crud_normalises_and_validates_sources(): void
    {
        $anime = Anime::factory()->create();
        $page = Livewire::actingAs($this->admin)->test(EpisodeManager::class, ['anime' => $anime]);

        $page->call('create')->assertSet('number', '1')->set('source', 'https://youtu.be/7JUTF_faWKE?t=3')->call('save')->assertHasNoErrors();
        $episode = $anime->episodes()->sole();
        $this->assertSame(['7JUTF_faWKE', null], [$episode->source, $episode->title]);

        $page->call('create')->assertSet('number', '2')->set(['number' => '1', 'source' => '7JUTF_faWKE'])->call('save')->assertHasErrors('number');
        foreach (['javascript:alert(1)//a.mp4', 'http://a.test/a.mp4', 'https://a.test/page'] as $source) {
            $page->set(['number' => '2', 'provider' => 'file', 'source' => $source])->call('save')->assertHasErrors('source');
        }

        $page->call('edit', $episode->id)->set(['provider' => 'file', 'source' => 'https://a.test/a.mp4'])->call('save')->assertHasNoErrors();
        $this->assertSame('https://a.test/a.mp4', $episode->fresh()->source);
        $page->call('delete', $episode->id);
        $this->assertModelMissing($episode);
    }

    public function test_episodes_of_another_anime_are_out_of_reach(): void
    {
        $other = Episode::factory()->create();

        Livewire::actingAs($this->admin)->test(EpisodeManager::class, ['anime' => Anime::factory()->create()])
            ->call('delete', $other->id)->assertNotFound();
        $this->assertModelExists($other);
    }

    public function test_search_and_add_anime(): void
    {
        $media = ['id' => 154587, 'title' => ['romaji' => 'Sousou no Frieren'], 'format' => 'TV', 'seasonYear' => 2023];
        Http::fake(['graphql.anilist.co' => Http::response(['data' => ['Page' => ['media' => [$media]]]]), '*' => Http::response('', 503)]);

        Livewire::actingAs($this->admin)->test(AddAnime::class)
            ->set('q', 'frieren')->call('search')->assertSee('Sousou no Frieren')
            ->call('add', 154587)->assertRedirect();
        $this->assertDatabaseHas('animes', ['slug' => 'sousou-no-frieren', 'imdb_rating' => null]);
    }

    public function test_anilist_outage_becomes_a_message(): void
    {
        Http::fake(['graphql.anilist.co' => Http::response('', 503)]);

        Livewire::actingAs($this->admin)->test(AddAnime::class)->set('q', 'frieren')->call('search')->assertHasErrors('q');
    }
}
