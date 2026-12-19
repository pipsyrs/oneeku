<?php

namespace Tests\Feature;

use App\Livewire\Dash\EditSettings;
use App\Models\User;
use App\Services\EpisodeSyncSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EpisodeScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-19 03:00:00 UTC'); // Saturday
    }

    /** @return array<string, array{EpisodeSyncSchedule, list<string>}> expected times in UTC */
    public static function schedules(): array
    {
        $jakarta = 'Asia/Jakarta'; // 10:00 local

        return [
            'hourly' => [new EpisodeSyncSchedule(true, 1, '08:15', 1, $jakarta), ['2026-12-19 03:15', '2026-12-19 04:15']],
            'every 6 hours' => [new EpisodeSyncSchedule(true, 6, '20:30', 1, $jakarta), ['2026-12-19 07:30', '2026-12-19 13:30']],
            'daily' => [new EpisodeSyncSchedule(true, 24, '09:00', 1, $jakarta), ['2026-12-20 02:00', '2026-12-21 02:00']],
            'weekly on Sunday' => [new EpisodeSyncSchedule(true, 168, '01:00', 0, $jakarta), ['2026-12-19 18:00', '2026-12-26 18:00']],
            'same clock time elsewhere' => [new EpisodeSyncSchedule(true, 24, '09:00', 1, 'America/New_York'), ['2026-12-19 14:00', '2026-12-20 14:00']],
        ];
    }

    #[DataProvider('schedules')]
    public function test_next_runs_follow_the_chosen_timezone(EpisodeSyncSchedule $schedule, array $expected): void
    {
        $this->assertSame($expected, array_map(fn ($run) => $run->utc()->format('Y-m-d H:i'), $schedule->nextRuns(2)));
    }

    public function test_due_once_per_slot_and_missed_runs_are_caught_up(): void
    {
        (new EpisodeSyncSchedule(true, 24, '10:30', 1, 'Asia/Jakarta'))->save();
        $due = fn () => EpisodeSyncSchedule::load()->isDue();

        $this->assertFalse($due());
        $this->travelTo('2026-12-19 03:30:00 UTC');
        $this->assertTrue($due());

        EpisodeSyncSchedule::markStarted();
        $this->assertFalse($due());

        $this->travelTo('2026-12-20 05:00:00 UTC'); // server was down at 10:30
        $this->assertTrue($due());

        (new EpisodeSyncSchedule(false, 1, '00:00', 1, 'Asia/Jakarta'))->save();
        $this->travel(5)->hours();
        $this->assertFalse($due());
    }

    public function test_scheduler_runs_the_sync_and_records_the_result(): void
    {
        $this->artisan('episodes:sync --all --scheduled')->assertSuccessful();

        $this->assertSame('Tidak ada perubahan episode.', EpisodeSyncSchedule::lastRun()['summary']);
        $this->assertFalse(EpisodeSyncSchedule::load()->isDue());
    }

    public function test_settings_page_is_for_superadmins_and_validates(): void
    {
        $this->actingAs(User::factory()->create()->refresh())->get('/oneeku-dash/pengaturan')->assertForbidden();

        Livewire::actingAs(User::factory()->superadmin()->create()->refresh())->test(EditSettings::class)
            ->assertSet('timezone', '')->assertSee('Penjadwal belum berjalan')
            ->set('timezone', 'Mars/Base')->call('save')->assertHasErrors('timezone')
            ->set(['timezone' => 'Asia/Makassar', 'every_hours' => '5'])->call('save')->assertHasErrors('every_hours')
            ->set(['every_hours' => '168', 'weekday' => '0', 'time' => '25:00'])->call('save')->assertHasErrors('time')
            ->set('time', '07:45')->assertSee('Minggu, 20 Desember 2026 pukul 07.45')
            ->call('save')->assertHasNoErrors();

        $saved = EpisodeSyncSchedule::load();
        $this->assertSame([true, 168, '07:45', 0, 'Asia/Makassar'], [$saved->enabled, $saved->everyHours, $saved->time, $saved->weekday, $saved->timezone]);
    }
}
