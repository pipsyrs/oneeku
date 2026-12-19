@props(['title'])
@php
    $nav = array_filter([
        'dash.home' => ['Ringkasan', 'dash.home'],
        'dash.anime.index' => ['Anime', 'dash.anime.*', App\Models\Anime::class],
        'dash.users.index' => ['Pengguna', 'dash.users.*', App\Models\User::class],
        'dash.settings' => ['Pengaturan', 'dash.settings', App\Models\Setting::class],
        'dash.profile' => ['Profil saya', 'dash.profile'],
    ], fn ($item) => ! isset($item[2]) || auth()->user()->can('viewAny', $item[2]));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} | Dashboard {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="lg:grid lg:min-h-screen lg:grid-cols-[15rem_minmax(0,1fr)]">
    <header class="theater bg-ink text-white">
        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 p-4 lg:sticky lg:top-0 lg:h-screen lg:flex-col lg:flex-nowrap lg:items-stretch lg:p-6">
            <a href="{{ route('dash.home') }}" class="font-display text-2xl">{{ Str::lower(config('app.name')) }}</a>
            <nav aria-label="Dashboard" class="order-last flex w-full gap-1 overflow-x-auto lg:order-none lg:mt-6 lg:flex-col">
                @foreach ($nav as $route => $item)
                    <a href="{{ route($route) }}" @if (request()->routeIs($item[1])) aria-current="page" @endif
                       class="flex min-h-11 shrink-0 items-center rounded-lg px-3 font-bold hover:bg-white/10 aria-[current=page]:bg-white aria-[current=page]:text-ink">{{ $item[0] }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-4 lg:mt-auto lg:ml-0 lg:block">
                <p class="hidden leading-snug sm:block"><span class="block truncate font-bold">{{ auth()->user()->name }}</span><span class="text-sm text-white/75">{{ auth()->user()->role->label() }}</span></p>
                <form action="{{ route('dash.logout') }}" method="post" class="lg:mt-3">@csrf<button class="min-h-11 cursor-pointer font-bold underline underline-offset-4">Keluar</button></form>
            </div>
        </div>
    </header>
    <main class="min-w-0 p-4 sm:p-8 lg:p-10">
        <h1 class="text-3xl">{{ $title }}</h1>
        <p role="status" data-notice @if (! session('status')) hidden @endif class="sticky top-4 z-10 mt-5 rounded-lg bg-ramune px-4 py-3 font-bold">{{ session('status') }}</p>
        <div class="mt-8">{{ $slot }}</div>
    </main>
</body>
</html>
