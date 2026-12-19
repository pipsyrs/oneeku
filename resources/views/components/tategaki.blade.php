@props(['title', 'height'])
@php($length = mb_strlen($title ?? ''))
{{-- Vertical Japanese title, sized to fit whole; skipped when it is very long or not Japanese. --}}
@if ($length && $length <= 18 && preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}]/u', $title))
    <p lang="ja" {{ $attributes->class('tategaki hidden whitespace-nowrap lg:block') }} style="font-size: min(3.75rem, calc({{ $height }} / {{ $length }}))">{{ $title }}</p>
@endif
