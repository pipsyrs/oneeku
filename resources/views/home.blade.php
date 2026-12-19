<x-layout japanese :canonical="route('home')" :image="$heroes->first()?->banner_url">
    <h1 class="sr-only">{{ config('app.name') }}, streaming anime dari kanal resmi</h1>

    @if ($heroes->isEmpty())
        <div class="wrap py-24">
            <h2 class="text-3xl">Katalog masih kosong</h2>
            <p class="mt-3 max-w-prose">Jalankan <code>php artisan anime:sync</code> di server untuk mengisi daftar anime.</p>
        </div>
    @else
        <section data-hero aria-label="Pilihan utama">
            @foreach ($heroes as $hero)
                <article data-slide @if (! $loop->first) hidden @endif class="eyecatch eyecatch-enter on-accent relative overflow-hidden"
                         style="--accent: {{ $hero->accent() }}; --on-accent: {{ $hero->onAccent() }}">
                    <div class="wrap grid grid-cols-[1fr_auto] items-end gap-x-6 gap-y-6 pt-4 lg:min-h-[30rem] lg:pt-8 lg:grid-cols-[minmax(0,1fr)_auto_auto] lg:gap-x-10">
                        <div class="col-span-2 self-center pb-8 lg:col-span-1 lg:pb-10">
                            <h2 class="line-clamp-3 text-4xl leading-[1.1] sm:text-5xl xl:text-6xl">{{ $hero->title_english ?? $hero->title }}</h2>
                            <p class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 font-bold">
                                <x-imdb :rating="$hero->imdb_rating" class="text-base" />
                                <span>{{ $hero->genres->take(3)->pluck('name')->join(', ') }}</span>
                            </p>
                            <p class="mt-4 line-clamp-3 max-w-xl leading-relaxed">{{ $hero->synopsis }}</p>
                            <div class="mt-6 flex flex-wrap gap-3">
                                <a href="{{ route('anime.show', $hero) }}" @class(['btn btn-primary', 'is-ink' => $hero->onAccent() !== '#ffffff'])>{{ $hero->episodes_count ? 'Pilih episode' : 'Lihat detail' }}</a>
                            </div>
                        </div>
                        <picture class="contents">
                            <source media="(min-width: 64rem)" srcset="{{ $hero->cover_url }}">
                            <img src="{{ $hero->banner_url ?? $hero->cover_url }}" alt="Poster {{ $hero->title }}" width="460" height="650" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                                 class="order-first col-span-2 h-48 w-full rounded-lg object-cover sm:h-64 lg:order-none lg:col-span-1 lg:h-[27rem] lg:w-auto lg:self-end lg:rounded-b-none">
                        </picture>
                        @if ($hero->title_native)
                            <p lang="ja" aria-hidden="true" class="tategaki hidden max-h-[27rem] self-start overflow-hidden text-5xl lg:block xl:text-6xl">{{ Str::limit($hero->title_native, 14, '') }}</p>
                        @endif
                    </div>
                </article>
            @endforeach

            <ul class="wrap mt-4 grid grid-cols-5 gap-2 sm:gap-4">
                @foreach ($heroes as $hero)
                    <li>
                        <button type="button" data-pick aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                class="flex w-full cursor-pointer items-center gap-3 rounded-lg border-2 border-transparent bg-paper p-1.5 text-left hover:border-line aria-pressed:border-ink">
                            <img src="{{ $hero->cover_url }}" alt="" width="48" height="64" class="aspect-[3/4] w-full rounded object-cover sm:w-12">
                            <span class="sr-only leading-tight font-bold md:not-sr-only md:line-clamp-2 md:text-sm">{{ $hero->title }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-section title="Lanjutkan menonton" data-shelf="history" hidden>
        <ul data-items class="scroller"></ul>
        <x-shelf-item />
    </x-section>

    @if ($today->isNotEmpty())
        <x-section title="Tayang hari ini" :href="route('schedule')" more="Jadwal seminggu">
            <ol class="scroller">
                @foreach ($today as $anime)
                    <li class="w-64 shrink-0 snap-start">
                        <a href="{{ route('anime.show', $anime) }}" class="group flex h-full gap-3 rounded-lg bg-paper p-3">
                            <img src="{{ $anime->cover_url }}" alt="" width="64" height="90" loading="lazy" class="h-24 w-16 shrink-0 rounded object-cover">
                            <span class="min-w-0">
                                <time datetime="{{ $anime->next_airing_at->toIso8601String() }}" class="font-display text-xl">{{ $anime->next_airing_at->format('H.i') }}</time>
                                <span class="line-clamp-2 text-sm leading-snug font-bold group-hover:underline">{{ $anime->title }}</span>
                                <span class="text-sm text-ink-soft">Episode {{ $anime->next_airing_episode }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </x-section>
    @endif

    @if ($watchable->isNotEmpty())
        <x-section title="Bisa ditonton di sini" :href="route('anime.index', ['tonton' => 1])" more="Semua yang bisa ditonton">
            <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($watchable as $anime)
                    <x-poster :anime="$anime" :note="$anime->episodes_count.' episode'" />
                @endforeach
            </div>
        </x-section>
    @endif

    @if ($topRated->isNotEmpty())
        <x-section title="Rating IMDb tertinggi" :href="route('anime.index', ['urut' => 'imdb'])" more="Urutkan semua">
            <ol class="grid grid-cols-[minmax(0,1fr)] gap-x-10 rounded-xl bg-paper px-5 py-3 md:grid-flow-col md:grid-cols-2 md:grid-rows-5">
                @foreach ($topRated as $anime)
                    <li class="border-b border-line last:border-0 md:nth-[5]:border-0">
                        <a href="{{ route('anime.show', $anime) }}" class="group flex items-center gap-4 py-3">
                            <span class="w-9 text-center font-display text-2xl text-hydrangea">{{ $loop->iteration }}</span>
                            <img src="{{ $anime->cover_url }}" alt="" width="40" height="56" loading="lazy" class="h-14 w-10 rounded object-cover">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-bold group-hover:underline">{{ $anime->title }}</span>
                                <span class="text-sm text-ink-soft">{{ Number::format($anime->imdb_votes, locale: 'id') }} suara</span>
                            </span>
                            <x-imdb :rating="$anime->imdb_rating" />
                        </a>
                    </li>
                @endforeach
            </ol>
        </x-section>
    @endif

    @if ($season->isNotEmpty())
        <x-section title="Sedang tayang" :href="route('anime.index', ['status' => 'RELEASING'])" more="Semua yang sedang tayang">
            <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($season as $anime)
                    <x-poster :anime="$anime" :note="'Ep '.$anime->next_airing_episode.', '.$anime->next_airing_at->translatedFormat('l H.i')" />
                @endforeach
            </div>
        </x-section>
    @endif
</x-layout>
