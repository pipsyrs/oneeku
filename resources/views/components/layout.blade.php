@props(['title' => null, 'description' => 'Tonton anime dari kanal resmi, lihat jadwal tayang minggu ini, dan bandingkan rating IMDb.', 'image' => null, 'theater' => false, 'japanese' => false, 'overlay' => null, 'noindex' => false, 'canonical' => null])
@php
    $site = config('app.name');
    $fullTitle = $title ? "{$title} | {$site}" : "{$site}: streaming anime, jadwal tayang, dan rating IMDb";
    $nav = ['anime.index' => 'Jelajahi', 'schedule' => 'Jadwal', 'library' => 'Daftarku'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    @if ($noindex)
        <meta name="robots" content="noindex, follow">
    @else
        <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    @endif
    <meta name="theme-color" content="{{ $theater ? '#1c1b45' : '#e9edf8' }}">
    <meta property="og:site_name" content="{{ $site }}">
    <meta property="og:title" content="{{ $title ?? $site }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    <meta property="og:type" content="website">
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="sitemap" type="application/xml" href="{{ route('sitemap') }}">
    <link rel="preconnect" href="https://s4.anilist.co">
    @foreach (['dela-gothic-one/files/dela-gothic-one-latin-400-normal', 'zen-kaku-gothic-new/files/zen-kaku-gothic-new-latin-400-normal', 'zen-kaku-gothic-new/files/zen-kaku-gothic-new-latin-700-normal'] as $font)
        <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset("node_modules/@fontsource/{$font}.woff2") }}" crossorigin>
    @endforeach
    {{ $head ?? '' }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['flex min-h-screen flex-col', 'theater bg-ink text-white' => $theater])>
    <a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-paper focus:p-3 focus:text-ink">Lewati ke isi</a>

    {{-- overlay: text color of the hero the bar floats over; app.js updates it and the data-state. --}}
    <header @if ($overlay) data-overlay style="--on-accent: {{ $overlay }}" @endif @class(['topbar fixed inset-x-0 top-0 z-30' => $overlay])>
    <div class="wrap flex flex-wrap items-center gap-x-8 gap-y-2 py-4">
        <a href="{{ route('home') }}" class="font-display text-2xl" aria-label="{{ $site }}, beranda">{{ Str::lower($site) }}</a>
        <nav aria-label="Utama" class="order-last flex w-full gap-6 sm:order-none sm:w-auto">
            @foreach ($nav as $route => $label)
                <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
                   class="border-b-3 border-transparent py-2 font-bold hover:border-current aria-[current=page]:border-rose">{{ $label }}</a>
            @endforeach
        </nav>
        <form action="{{ route('anime.index') }}" role="search" class="ml-auto min-w-0 flex-1 sm:max-w-72">
            <label for="cari" class="sr-only">Cari judul anime</label>
            <input id="cari" name="q" type="search" maxlength="100" placeholder="Cari judul anime" value="{{ is_string(request('q')) ? request('q') : '' }}" class="field rounded-full px-5">
        </form>
    </div>
    </header>

    <main id="isi" class="flex-1 pb-20">{{ $slot }}</main>

    <footer @class(['py-10 text-sm', 'bg-paper text-ink-soft' => ! $theater, 'border-t border-white/15 text-white/75' => $theater])>
        <div class="wrap grid gap-4 md:grid-cols-2">
            <p class="max-w-prose">Video diputar langsung dari kanal resmi pemegang lisensi. {{ $site }} tidak menyimpan file video anime.</p>
            <p class="max-w-prose md:justify-self-end">Data katalog dari <a class="underline" href="https://anilist.co" rel="noopener">AniList</a>. Information courtesy of <a class="underline" href="https://www.imdb.com" rel="noopener">IMDb</a>. Used with permission.</p>
        </div>
    </footer>
    @if ($japanese)
        @vite('resources/css/japanese.css')
    @endif
</body>
</html>
