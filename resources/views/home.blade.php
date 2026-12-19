<x-layout japanese :overlay="$heroes->first()?->onAccent()" :canonical="route('home')" :image="$heroes->first()?->banner_url">
    <h1 class="sr-only">{{ config('app.name') }}, streaming anime dari kanal resmi</h1>

    @if ($heroes->isEmpty())
        <div class="wrap py-24">
            <h2 class="text-3xl">Katalog masih kosong</h2>
            <p class="mt-3 max-w-prose">Jalankan <code>php artisan anime:sync</code> di server untuk mengisi daftar anime.</p>
        </div>
    @else
        <section data-hero aria-label="Pilihan utama" aria-roledescription="karusel" class="hero">
            @foreach ($heroes as $hero)
                <article data-slide data-on-accent="{{ $hero->onAccent() }}" data-accent="{{ $hero->accent() }}" @if ($loop->first) data-active @else inert @endif
                         class="hero-slide eyecatch on-accent" style="--accent: {{ $hero->accent() }}; --on-accent: {{ $hero->onAccent() }}">
                    <div class="wrap grid h-full grid-cols-[minmax(0,1fr)] content-center items-center gap-x-10 gap-y-6 pt-28 pb-32 sm:pt-24 lg:grid-cols-[minmax(0,1fr)_auto_auto] lg:pb-32">
                        <div>
                            <h2 class="line-clamp-3 text-4xl leading-[1.1] sm:text-5xl lg:text-6xl xl:text-7xl">{{ $hero->title_english ?? $hero->title }}</h2>
                            <p class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 font-bold lg:mt-6">
                                <x-imdb :rating="$hero->imdb_rating" class="text-base" />
                                <span>{{ $hero->genres->take(3)->pluck('name')->join(', ') }}</span>
                            </p>
                            <p class="hero-synopsis mt-4 line-clamp-3 max-w-xl leading-relaxed lg:text-lg">{{ $hero->synopsis }}</p>
                            <a href="{{ route('anime.show', $hero) }}" @class(['btn btn-primary mt-6', 'is-ink' => $hero->onAccent() !== '#ffffff'])>{{ $hero->episodes_count ? 'Pilih episode' : 'Lihat detail' }}<span class="sr-only"> {{ $hero->title }}</span></a>
                        </div>
                        {{-- Later slides load after the page, so they do not compete with the first one. --}}
                        <picture class="contents">
                            <source class="hidden" media="(min-width: 64rem)" {{ $loop->first ? 'srcset' : 'data-srcset' }}="{{ $hero->cover_url }}">
                            <img {{ $loop->first ? 'src' : 'data-src' }}="{{ $hero->banner_url ?? $hero->cover_url }}" alt="Poster {{ $hero->title }}" width="460" height="650" @if ($loop->first) fetchpriority="high" @endif
                                 class="order-first h-[26svh] w-full rounded-lg object-cover lg:order-none lg:h-[min(64svh,44rem)] lg:w-auto">
                        </picture>
                        <x-tategaki :title="$hero->title_native" height="62svh" aria-hidden="true" />
                    </div>
                </article>
            @endforeach

            <div class="hero-controls">
                <div class="wrap flex items-center gap-2 pb-5 sm:gap-3">
                    <ul class="grid min-w-0 flex-1 grid-cols-5 gap-2 sm:gap-3">
                        @foreach ($heroes as $hero)
                            <li>
                                <button type="button" data-pick aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="hero-pick group">
                                    <img src="{{ $hero->cover_url }}" alt="" width="48" height="64" loading="lazy" fetchpriority="low" class="aspect-[3/4] w-full rounded object-cover sm:w-11">
                                    <span class="sr-only leading-tight font-bold md:not-sr-only md:line-clamp-2 md:text-sm">{{ $hero->title }}</span>
                                    <span data-progress class="hero-progress"></span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    <button type="button" data-autoplay hidden aria-label="Jeda pergantian otomatis" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full bg-paper text-ink">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="size-5"><path data-icon="pause" d="M6 5h4v14H6zM14 5h4v14h-4z"/><path data-icon="play" hidden d="M8 5l11 7-11 7z"/></svg>
                    </button>
                </div>
            </div>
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
