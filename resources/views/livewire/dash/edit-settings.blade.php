<form wire:submit="save" class="panel max-w-2xl">
    <h2 class="text-xl">Sinkronisasi episode otomatis</h2>
    <p class="mt-2 max-w-prose text-ink-soft">Menambah, memperbarui, dan menghapus episode sesuai playlist YouTube tanpa perlu menekan tombol.</p>

    @unless ($schedulerAlive)
        <p role="alert" class="mt-4 rounded-lg border-2 border-rose px-4 py-3"><strong>Penjadwal belum berjalan.</strong> Sinkronisasi otomatis baru aktif setelah <code>composer run dev</code> atau <code>php artisan schedule:work</code> dijalankan di server. Di Docker sudah otomatis.</p>
    @endunless

    <div class="mt-6 grid gap-5 sm:grid-cols-2">
        <label class="flex gap-3 sm:col-span-2">
            <input type="checkbox" wire:model.live="enabled" class="mt-1 size-5 shrink-0 accent-rose">
            <span class="font-bold">Aktifkan sinkronisasi otomatis</span>
        </label>

        <div>
            <label for="every_hours" class="font-bold">Seberapa sering</label>
            <select id="every_hours" wire:model.live="every_hours" class="field mt-1">
                @foreach (App\Services\EpisodeSyncSchedule::INTERVALS as $hours => $label)<option value="{{ $hours }}">{{ $label }}</option>@endforeach
            </select>
            @error('every_hours')<p class="mt-1 font-bold text-rose">{{ $message }}</p>@enderror
        </div>

        @if ($every_hours === '168')
            <div wire:key="weekday">
                <label for="weekday" class="font-bold">Hari</label>
                <select id="weekday" wire:model.live="weekday" class="field mt-1">
                    @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                @error('weekday')<p class="mt-1 font-bold text-rose">{{ $message }}</p>@enderror
            </div>
        @endif

        <div wire:key="time">
            <label for="time" class="font-bold">{{ (int) $every_hours < 24 ? 'Dihitung mulai jam' : 'Jam' }}</label>
            <input id="time" type="time" wire:model.live.blur="time" required class="field mt-1">
            @error('time')<p class="mt-1 font-bold text-rose">{{ $message }}</p>@enderror
        </div>

        <div wire:key="timezone" class="sm:col-span-2">
            <label for="timezone" class="font-bold">Zona waktu</label>
            <select id="timezone" wire:model.live="timezone" data-timezone class="field mt-1">
                <option value="">Pilih zona waktu</option>
                @foreach ($timezones as $name)<option value="{{ $name }}">{{ str_replace('_', ' ', $name) }}</option>@endforeach
            </select>
            @error('timezone')<p class="mt-1 font-bold text-rose">{{ $message }}</p>@enderror
            <div wire:ignore><button type="button" data-use-timezone hidden class="mt-1 min-h-9 cursor-pointer text-left font-bold text-hydrangea underline"></button></div>
        </div>
    </div>

    @if ($nextRuns)
        <div class="mt-6 rounded-lg bg-mist p-4">
            <p class="font-bold">Tiga sinkronisasi berikutnya</p>
            <ol class="mt-1">
                @foreach ($nextRuns as $run)<li>{{ $run->translatedFormat('l, j F Y') }} pukul {{ $run->format('H.i') }} ({{ $run->format('T') }})</li>@endforeach
            </ol>
        </div>
    @endif

    @if ($lastRun)
        @php($startedAt = Illuminate\Support\Carbon::parse($lastRun['startedAt'])->setTimezone($nextRuns ? $timezone : config('app.timezone')))
        <p class="mt-4">Terakhir berjalan otomatis {{ $startedAt->translatedFormat('l, j F') }} pukul {{ $startedAt->format('H.i') }}.
            <span @class(['font-bold text-rose' => ! $lastRun['ok']])>{{ $lastRun['summary'] ?? 'Sedang berjalan atau terhenti sebelum selesai.' }}</span></p>
    @endif

    <button class="btn btn-primary mt-6">Simpan pengaturan</button>
</form>
