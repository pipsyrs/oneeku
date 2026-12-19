<div>
    <form wire:submit="search" class="flex flex-wrap items-start gap-3">
        <div class="w-full max-w-md"><x-input name="q" label="Cari di AniList" type="search" maxlength="100" required hint="Pakai judul romaji atau Inggris." /></div>
        <button class="btn btn-primary sm:mt-7"><span wire:loading.remove wire:target="search">Cari</span><span wire:loading wire:target="search">Mencari…</span></button>
    </form>

    @if ($results !== null)
        <ul class="mt-6 grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
            @forelse ($results as $item)
                <li wire:key="{{ $item['id'] }}" class="flex gap-4 rounded-xl bg-paper p-4">
                    <img src="{{ $item['cover'] }}" alt="" width="72" height="104" loading="lazy" class="h-26 w-18 shrink-0 rounded object-cover">
                    <div class="flex min-w-0 flex-col items-start">
                        <p class="line-clamp-2 font-bold">{{ $item['title'] }}</p>
                        <p class="text-sm text-ink-soft">{{ App\Enums\AnimeFormat::tryFrom($item['format'] ?? '')?->label() }} {{ $item['year'] }}</p>
                        @if ($owned->has($item['id']))
                            <a href="{{ route('dash.anime.edit', $owned[$item['id']]) }}" class="mt-auto font-bold text-hydrangea underline">Sudah ada, buka</a>
                        @else
                            <button type="button" wire:click="add({{ $item['id'] }})" wire:loading.attr="disabled" class="mt-auto cursor-pointer font-bold text-rose underline disabled:opacity-50">Tambah anime</button>
                        @endif
                    </div>
                </li>
            @empty
                <li class="panel">AniList tidak menemukan judul itu. Coba ejaan lain.</li>
            @endforelse
        </ul>
    @endif
</div>
