@props(['anime', 'note' => null, 'heading' => 'h3'])
<a href="{{ route('anime.show', $anime) }}" {{ $attributes->class('group block') }}>
    <span class="relative block aspect-[2/3] overflow-hidden rounded-lg" style="background: {{ $anime->accent() }}">
        @if ($anime->cover_url)
            <img src="{{ $anime->cover_url }}" alt="" width="300" height="450" loading="lazy" decoding="async" class="size-full object-cover">
        @endif
        <x-imdb :rating="$anime->imdb_rating" class="absolute bottom-2 left-2" />
    </span>
    <{{ $heading }} class="mt-2 line-clamp-2 leading-snug font-bold group-hover:underline">{{ $anime->title }}</{{ $heading }}>
    <p class="text-sm text-ink-soft">{{ $note ?? collect([$anime->format?->label(), $anime->season_year])->filter()->join(', ') }}</p>
</a>
