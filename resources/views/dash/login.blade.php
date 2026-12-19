<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk | {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-hydrangea p-4">
    <main class="w-full max-w-md rounded-2xl bg-paper p-6 sm:p-10">
        <p class="font-display text-2xl text-hydrangea">{{ Str::lower(config('app.name')) }}</p>
        <h1 class="mt-6 text-3xl">Masuk ke dashboard</h1>
        <form action="{{ route('dash.login.store') }}" method="post" class="mt-6 space-y-5">
            @csrf
            <x-input :model="false" name="email" label="Email" type="email" autocomplete="username" required autofocus />
            <x-input :model="false" name="password" label="Password" type="password" autocomplete="current-password" required />
            <label class="flex items-center gap-3"><input type="checkbox" name="remember" value="1" class="size-5 accent-rose"> Tetap masuk di perangkat ini</label>
            <button class="btn btn-primary w-full">Masuk</button>
        </form>
    </main>
</body>
</html>
