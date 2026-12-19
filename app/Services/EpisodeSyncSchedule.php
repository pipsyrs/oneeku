<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Cron\CronExpression;

/** When episodes are synced automatically; edited on the dashboard settings page. */
final readonly class EpisodeSyncSchedule
{
    /** Interval in hours => label. Every interval under a day divides 24, so the times repeat daily. */
    public const INTERVALS = [
        1 => 'Setiap jam',
        2 => 'Setiap 2 jam',
        3 => 'Setiap 3 jam',
        6 => 'Setiap 6 jam',
        12 => 'Setiap 12 jam',
        24 => 'Setiap hari',
        168 => 'Setiap minggu',
    ];

    private const KEY = 'episode_sync';

    private const LAST_RUN_KEY = 'episode_sync_last_run';

    public function __construct(
        public bool $enabled = true,
        public int $everyHours = 3,
        public string $time = '00:20',
        public int $weekday = 1,
        public ?string $timezone = null,
        public ?string $savedAt = null,
    ) {}

    public static function load(): self
    {
        return new self(...Setting::read(self::KEY));
    }

    public function save(): void
    {
        Setting::store(self::KEY, ['savedAt' => now()->toIso8601String()] + get_object_vars($this));
    }

    public function cron(): string
    {
        [$hour, $minute] = array_map(intval(...), explode(':', $this->time));

        return match (true) {
            $this->everyHours === 168 => "{$minute} {$hour} * * {$this->weekday}",
            $this->everyHours === 24 => "{$minute} {$hour} * * *",
            default => "{$minute} ".implode(',', range($hour % $this->everyHours, 23, $this->everyHours)).' * * *',
        };
    }

    /** @return list<CarbonImmutable> upcoming runs in the chosen timezone */
    public function nextRuns(int $count = 1, ?CarbonInterface $after = null): array
    {
        $timezone = $this->timezone ?? config('app.timezone');
        $dates = (new CronExpression($this->cron()))->getMultipleRunDates($count, $after ?? now(), false, false, $timezone);

        return array_map(fn ($date) => CarbonImmutable::instance($date)->setTimezone($timezone), $dates);
    }

    /** Compares with the last run instead of the current minute, so a run missed during downtime is caught up. */
    public function isDue(): bool
    {
        if (! $this->enabled) {
            return false;
        }

        $since = collect([self::lastRun()['startedAt'] ?? null, $this->savedAt])
            ->filter()
            ->map(fn ($date) => CarbonImmutable::parse($date))
            ->max() ?? now()->subHours($this->everyHours);

        return $this->nextRuns(1, $since)[0]->lessThanOrEqualTo(now());
    }

    /** @return array{startedAt?: string, summary?: ?string, ok?: bool} */
    public static function lastRun(): array
    {
        return Setting::read(self::LAST_RUN_KEY);
    }

    public static function markStarted(): void
    {
        Setting::store(self::LAST_RUN_KEY, ['startedAt' => now()->toIso8601String(), 'summary' => null, 'ok' => true]);
    }

    public static function markFinished(string $summary, bool $ok): void
    {
        Setting::store(self::LAST_RUN_KEY, ['summary' => $summary, 'ok' => $ok] + self::lastRun());
    }
}
