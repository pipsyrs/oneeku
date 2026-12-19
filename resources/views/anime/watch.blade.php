@php
    $label = "{$anime->title} episode {$episode->number}";
    $history = [
        'anime' => $anime->slug,
        'url' => route('anime.watch', [$anime, $episode->number], false),
        'title' => $anime->title,
        'cover' => $anime->cover_url,
        'note' => "Episode {$episode->number}",
    ];
@endphp
<x-layout theater :title="$label" :description="'Tonton '.$label.' dari kanal resmi.'" :image="$episode->thumbnailUrl() ?? $anime->cover_url">
    <div data-watching="{{ json_encode($history) }}" class="wrap grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0">
            @if ($episode->provider === App\Enums\VideoProvider::Youtube)
                <iframe src="{{ $episode->embedUrl() }}" title="{{ $label }}" allowfullscreen allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                        referrerpolicy="strict-origin-when-cross-origin" class="aspect-video w-full rounded-lg bg-black"></iframe>
            @else
                <video src="{{ $episode->embedUrl() }}" controls playsinline preload="metadata" class="aspect-video w-full rounded-lg bg-black"></video>
            @endif

            <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-2xl sm:text-3xl"><a href="{{ route('anime.show', $anime) }}" class="hover:underline">{{ $anime->title }}</a></h1>
                    <p class="mt-2 text-lg">Episode {{ $episode->number }}{{ $episode->title ? ': '.$episode->title : '' }}</p>
                    @if ($episode->credit)
                        <p class="mt-1 text-white/75">Video oleh {{ $episode->credit }}</p>
                    @endif
                </div>
                <nav aria-label="Episode" class="flex gap-3">
                    @if ($previous)
                        <a href="{{ route('anime.watch', [$anime, $previous->number]) }}" rel="prev" class="btn border-2 border-white/40 hover:border-white">Episode {{ $previous->number }}</a>
                    @endif
                    @if ($next)
                        <a href="{{ route('anime.watch', [$anime, $next->number]) }}" rel="next" class="btn bg-ramune text-ink hover:bg-white">Lanjut episode {{ $next->number }}</a>
                    @endif
                </nav>
            </div>

            @if ($episode->provider === App\Enums\VideoProvider::Youtube)
                <p class="mt-6 max-w-prose text-white/75">Video tidak bisa diputar? Pemegang lisensi membatasi sebagian video per negara.
                    <a href="https://www.youtube.com/watch?v={{ $episode->source }}" rel="noopener" target="_blank" class="text-white underline">Buka di YouTube</a></p>
            @endif
        </div>

        <aside aria-label="Daftar episode">
            <h2 class="text-xl">{{ $episodes->count() }} episode</h2>
            <ol class="mt-3 max-h-[34rem] space-y-1 overflow-y-auto pr-1">
                @foreach ($episodes as $item)
                    <li>
                        <a href="{{ route('anime.watch', [$anime, $item->number]) }}" @if ($item->is($episode)) aria-current="true" data-current @endif
                           class="flex items-center gap-3 rounded-lg p-2 hover:bg-white/10 aria-[current=true]:bg-white aria-[current=true]:text-ink">
                            <span class="block aspect-video w-24 shrink-0 overflow-hidden rounded bg-black">
                                @if ($item->thumbnailUrl())
                                    <img src="{{ $item->thumbnailUrl() }}" alt="" width="160" height="90" loading="lazy" class="size-full object-cover">
                                @endif
                            </span>
                            <span class="min-w-0"><span class="block font-bold">Episode {{ $item->number }}</span><span class="line-clamp-1 text-sm">{{ $item->title }}</span></span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
</x-layout>
