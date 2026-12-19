<x-layout title="Jadwal tayang anime minggu ini" description="Jam tayang anime tujuh hari ke depan dalam waktu Indonesia Barat (WIB).">
    <div class="wrap pt-8">
        <h1 class="text-3xl sm:text-4xl">Jadwal tujuh hari ke depan</h1>
        <p class="mt-3 max-w-prose">Jam tayang di Jepang, ditulis dalam WIB. Episode di layanan resmi bisa muncul beberapa saat setelahnya.</p>

        <nav aria-label="Hari" class="mt-6 flex gap-2 overflow-x-auto pb-2">
            @foreach ($days as $day)
                <a href="#{{ $day->toDateString() }}" class="btn shrink-0 bg-paper hover:bg-ink hover:text-white">{{ $loop->first ? 'Hari ini' : $day->translatedFormat('l') }}</a>
            @endforeach
        </nav>

        @foreach ($days as $day)
            @php($items = $airing->get($day->toDateString(), collect()))
            <section id="{{ $day->toDateString() }}" class="mt-10 grid scroll-mt-6 gap-x-10 gap-y-4 border-t-2 border-ink pt-5 lg:grid-cols-[12rem_minmax(0,1fr)]">
                <h2 class="text-2xl">{{ $day->translatedFormat('l') }} <span class="block font-sans text-base font-bold text-ink-soft">{{ $day->translatedFormat('j F') }}</span></h2>
                @if ($items->isEmpty())
                    <p class="text-ink-soft">Tidak ada jadwal.</p>
                @else
                    <ol class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($items as $anime)
                            <li>
                                <a href="{{ route('anime.show', $anime) }}" class="group flex h-full gap-4 rounded-lg bg-paper p-3">
                                    <img src="{{ $anime->cover_url }}" alt="" width="56" height="80" loading="lazy" class="h-20 w-14 shrink-0 rounded object-cover">
                                    <span class="min-w-0">
                                        <time datetime="{{ $anime->next_airing_at->toIso8601String() }}" class="font-display text-xl">{{ $anime->next_airing_at->format('H.i') }}</time>
                                        <span class="line-clamp-2 leading-snug font-bold group-hover:underline">{{ $anime->title }}</span>
                                        <span class="text-sm text-ink-soft">Episode {{ $anime->next_airing_episode }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endforeach
    </div>
</x-layout>
