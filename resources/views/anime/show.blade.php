@php
    $description = Str::limit(preg_replace('/\s+/', ' ', $anime->synopsis ?? "Info, rating IMDb, dan tempat menonton {$anime->title}."), 155);
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => $anime->format === App\Enums\AnimeFormat::Movie ? 'Movie' : 'TVSeries',
        'name' => $anime->title,
        'alternateName' => $anime->title_english,
        'description' => $description,
        'image' => $anime->cover_url,
        'genre' => $anime->genres->pluck('name')->all(),
        'url' => route('anime.show', $anime),
        'sameAs' => $anime->imdb_id ? "https://www.imdb.com/title/{$anime->imdb_id}/" : null,
    ]);
    $saved = ['url' => route('anime.show', $anime, false), 'title' => $anime->title, 'cover' => $anime->cover_url, 'note' => $anime->format?->label()];
    $facts = array_filter([
        'Status' => $anime->status?->label(),
        'Format' => $anime->format?->label(),
        'Musim' => $anime->seasonLabel(),
        'Episode' => $anime->episodes_total,
        'Durasi' => $anime->duration ? $anime->duration.' menit' : null,
        'Studio' => $anime->studio,
        'Nilai AniList' => $anime->anilist_score ? $anime->anilist_score.' dari 100' : null,
    ]);
@endphp
<x-layout japanese :title="$anime->title" :description="$description" :image="$anime->banner_url ?? $anime->cover_url">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    </x-slot:head>

    <div class="eyecatch eyecatch-enter on-accent overflow-hidden" style="--accent: {{ $anime->accent() }}; --on-accent: {{ $anime->onAccent() }}">
        <div class="wrap grid items-end gap-x-10 gap-y-6 pt-8 sm:grid-cols-[auto_minmax(0,1fr)] lg:grid-cols-[auto_minmax(0,1fr)_auto]">
            @if ($anime->cover_url)
                <img src="{{ $anime->cover_url }}" alt="Poster {{ $anime->title }}" width="460" height="650" fetchpriority="high" class="w-40 rounded-lg sm:w-60 sm:rounded-b-none lg:w-72">
            @endif
            <div class="self-center pb-8">
                <h1 class="text-3xl leading-[1.15] sm:text-4xl xl:text-5xl">{{ $anime->title }}</h1>
                @if ($anime->title_english && $anime->title_english !== $anime->title)
                    <p class="mt-2 text-lg">{{ $anime->title_english }}</p>
                @endif
                @if ($anime->imdb_rating)
                    <p class="mt-5 flex flex-wrap items-center gap-3">
                        <a href="https://www.imdb.com/title/{{ $anime->imdb_id }}/" rel="noopener" class="inline-flex items-baseline gap-2 rounded-lg bg-imdb px-3 py-1.5 font-bold text-black">IMDb <span class="font-display text-2xl leading-none">{{ $anime->imdb_rating }}</span></a>
                        <span>{{ Number::format($anime->imdb_votes, locale: 'id') }} suara untuk seluruh seri</span>
                    </p>
                @endif
                <div class="mt-6 flex flex-wrap gap-3">
                    @if ($first = $anime->episodes->first())
                        <a href="{{ route('anime.watch', [$anime, $first->number]) }}" @class(['btn btn-primary', 'is-ink' => $anime->onAccent() !== '#ffffff'])>Tonton episode {{ $first->number }}</a>
                    @endif
                    <button type="button" hidden data-save="{{ json_encode($saved) }}" class="btn border-2 border-current">Simpan ke Daftarku</button>
                </div>
            </div>
            @if ($anime->title_native)
                <p lang="ja" class="tategaki hidden max-h-96 self-start overflow-hidden text-4xl lg:block xl:text-5xl">{{ Str::limit($anime->title_native, 16, '') }}</p>
            @endif
        </div>
    </div>

    <div class="wrap mt-10 grid gap-x-12 gap-y-10 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-12">
            <section>
                <h2 class="text-2xl">Episode</h2>
                @if ($anime->next_airing_at?->isFuture())
                    <p class="mt-2">Episode {{ $anime->next_airing_episode }} tayang di Jepang {{ $anime->next_airing_at->translatedFormat('l, j F') }} pukul {{ $anime->next_airing_at->format('H.i') }} WIB.</p>
                @endif
                @if ($anime->episodes->isEmpty())
                    <p class="mt-3 max-w-prose">Belum ada episode yang bisa diputar di sini.{{ $anime->streaming_links ? ' Tonton di layanan resmi di bawah ini.' : '' }}</p>
                @else
                    <ul class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($anime->episodes as $episode)
                            <li>
                                <a href="{{ route('anime.watch', [$anime, $episode->number]) }}" class="group block">
                                    <span class="block aspect-video overflow-hidden rounded-lg bg-ink">
                                        @if ($episode->thumbnailUrl())
                                            <img src="{{ $episode->thumbnailUrl() }}" alt="" width="320" height="180" loading="lazy" class="size-full object-cover">
                                        @endif
                                    </span>
                                    <span class="mt-1.5 block font-bold group-hover:underline">Episode {{ $episode->number }}</span>
                                    @if ($episode->title)
                                        <span class="line-clamp-1 text-sm text-ink-soft">{{ $episode->title }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($anime->streaming_links)
                <section>
                    <h2 class="text-2xl">Layanan resmi</h2>
                    <ul class="mt-4 flex flex-wrap gap-3">
                        @foreach (collect($anime->streaming_links)->unique('site') as $link)
                            <li><a href="{{ $link['url'] }}" rel="noopener nofollow" target="_blank" class="btn bg-paper hover:bg-ink hover:text-white">{{ $link['site'] }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($anime->synopsis)
                <section>
                    <h2 class="text-2xl">Sinopsis</h2>
                    <div class="mt-3 max-w-prose text-lg leading-relaxed whitespace-pre-line">{{ $anime->synopsis }}</div>
                </section>
            @endif

            @if ($anime->trailer_youtube_id)
                <section>
                    <h2 class="text-2xl">Trailer</h2>
                    <iframe src="https://www.youtube-nocookie.com/embed/{{ $anime->trailer_youtube_id }}" title="Trailer {{ $anime->title }}" loading="lazy" allowfullscreen
                            allow="encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" class="mt-4 aspect-video w-full max-w-3xl rounded-lg"></iframe>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <dl class="panel grid grid-cols-[auto_1fr] gap-x-6 gap-y-3">
                @foreach ($facts as $label => $value)
                    <dt class="text-ink-soft">{{ $label }}</dt>
                    <dd class="font-bold">{{ $value }}</dd>
                @endforeach
            </dl>
            <ul class="flex flex-wrap gap-2" aria-label="Genre">
                @foreach ($anime->genres as $genre)
                    <li><a href="{{ route('anime.index', ['genre' => $genre->slug]) }}" class="inline-flex min-h-9 items-center rounded-full bg-ramune px-4 font-bold hover:bg-ink hover:text-white">{{ $genre->name }}</a></li>
                @endforeach
            </ul>
        </aside>
    </div>

    <x-section title="Mirip dengan ini">
        <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($similar as $item)
                <x-poster :anime="$item" />
            @endforeach
        </div>
    </x-section>
</x-layout>
