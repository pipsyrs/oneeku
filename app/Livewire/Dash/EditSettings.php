<?php

namespace App\Livewire\Dash;

use App\Models\Setting;
use App\Services\EpisodeSyncSchedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengaturan')]
class EditSettings extends Component
{
    public bool $enabled = true;

    public string $every_hours = '3';

    public string $time = '00:20';

    public string $weekday = '1';

    /** Empty until saved once; the browser then fills in its own timezone. */
    public string $timezone = '';

    public function mount(): void
    {
        $schedule = EpisodeSyncSchedule::load();
        $this->enabled = $schedule->enabled;
        $this->every_hours = (string) $schedule->everyHours;
        $this->time = $schedule->time;
        $this->weekday = (string) $schedule->weekday;
        $this->timezone = $schedule->timezone ?? '';
    }

    public function save(): void
    {
        Gate::authorize('update', Setting::class);
        $this->validate($this->rules());
        $this->schedule()->save();
        $this->dispatch('notice', message: 'Pengaturan disimpan.');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'every_hours' => ['required', Rule::in(array_keys(EpisodeSyncSchedule::INTERVALS))],
            'time' => ['required', 'date_format:H:i'],
            'weekday' => ['required', 'integer', 'between:0,6'],
            // Browsers may report an older alias such as Asia/Calcutta.
            'timezone' => ['required', 'timezone:all_with_bc'],
        ];
    }

    private function schedule(): EpisodeSyncSchedule
    {
        return new EpisodeSyncSchedule($this->enabled, (int) $this->every_hours, $this->time, (int) $this->weekday, $this->timezone);
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Setting::class);

        $valid = Validator::make($this->all(), $this->rules())->passes();
        $timezones = timezone_identifiers_list();

        if ($valid && ! in_array($this->timezone, $timezones, true)) {
            $timezones[] = $this->timezone;
        }

        return view('livewire.dash.edit-settings', [
            'timezones' => $timezones,
            'nextRuns' => $valid && $this->enabled ? $this->schedule()->nextRuns(3) : [],
            'lastRun' => EpisodeSyncSchedule::lastRun(),
            'schedulerAlive' => Cache::get('scheduler.heartbeat', 0) > now()->subMinutes(3)->getTimestamp(),
        ]);
    }
}
