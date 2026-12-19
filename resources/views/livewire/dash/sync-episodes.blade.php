<section class="panel mt-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="max-w-prose">
            <h2 class="text-xl">Sinkronisasi episode</h2>
            <p class="mt-1 text-ink-soft">Menambah, memperbarui, dan menghapus episode otomatis sesuai playlist YouTube. Episode manual tidak diubah.</p>
        </div>
        @if ($queue)
            <button type="button" wire:key="cancel" wire:click="cancel" class="btn btn-quiet">Hentikan</button>
        @else
            <button type="button" wire:key="start" wire:click="start" wire:loading.attr="disabled" class="btn btn-primary disabled:opacity-60">Sinkronkan semua episode</button>
        @endif
    </div>

    @if ($queue)
        <progress value="{{ $done }}" max="{{ $total }}" aria-label="Kemajuan sinkronisasi" class="mt-5 h-3 w-full appearance-none overflow-hidden rounded-full bg-line [&::-moz-progress-bar]:bg-hydrangea [&::-webkit-progress-bar]:bg-line [&::-webkit-progress-value]:bg-hydrangea"></progress>
        <p class="mt-2">{{ $done }} dari {{ $total }} anime diperiksa. Biarkan halaman ini terbuka.</p>
    @elseif ($message)
        <p role="status" @class(['mt-4 font-bold', 'text-rose' => $isError])>{{ $message }}</p>
        @if ($total)<p class="mt-1">{{ $summary }}</p>@endif
    @endif
</section>
