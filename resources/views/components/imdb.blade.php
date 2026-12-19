@props(['rating'])
@if ($rating)
    <span {{ $attributes->class('inline-flex items-center rounded bg-imdb px-1.5 text-sm font-bold text-black') }}><span class="sr-only">Rating </span>IMDb&nbsp;{{ $rating }}</span>
@endif
