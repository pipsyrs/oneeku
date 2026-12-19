<x-dash title="Ringkasan">
    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-line sm:grid-cols-3 xl:grid-cols-5">
        @foreach ($counts as $label => $count)
            <div class="flex flex-col-reverse justify-end bg-paper p-5">
                <dt class="text-ink-soft">{{ $label }}</dt>
                <dd class="font-display text-3xl">{{ Number::format($count, locale: 'id') }}</dd>
            </div>
        @endforeach
    </dl>
    <p class="mt-3 text-ink-soft">{{ $lastSync ? 'Katalog terakhir diperbarui '.$lastSync->diffForHumans().'.' : 'Katalog belum pernah disinkronkan.' }}</p>

    @can('sync', App\Models\Episode::class)
        <livewire:dash.sync-episodes />
    @endcan

    <div class="mt-10 grid gap-8 xl:grid-cols-2">
        <section class="panel">
            <h2 class="text-xl">Sedang tayang, belum ada episode</h2>
            <ul class="mt-4 divide-y divide-line">
                @forelse ($missing as $anime)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <span class="min-w-0"><span class="block truncate font-bold">{{ $anime->title }}</span><span class="text-sm text-ink-soft">Episode {{ $anime->next_airing_episode }} tayang {{ $anime->next_airing_at->translatedFormat('l, j M H.i') }}</span></span>
                        <a href="{{ route('dash.anime.edit', $anime) }}" class="shrink-0 font-bold text-hydrangea underline">Tambah episode</a>
                    </li>
                @empty
                    <li class="py-3">Semua anime yang sedang tayang sudah punya episode.</li>
                @endforelse
            </ul>
        </section>
        <section class="panel">
            <h2 class="text-xl">Episode terbaru ditambahkan</h2>
            <ul class="mt-4 divide-y divide-line">
                @forelse ($recent as $episode)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <span class="min-w-0"><span class="block truncate font-bold">{{ $episode->anime->title }}</span><span class="text-sm text-ink-soft">Episode {{ $episode->number }}, {{ $episode->created_at->diffForHumans() }}</span></span>
                        <a href="{{ route('dash.anime.edit', $episode->anime) }}" class="shrink-0 font-bold text-hydrangea underline">Edit</a>
                    </li>
                @empty
                    <li class="py-3">Belum ada episode. Buka salah satu anime untuk mengimpor playlist resminya.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-dash>
