@props(['title', 'href' => null, 'more' => null])
<section {{ $attributes->class('wrap mt-16') }}>
    <div class="mb-5 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
        <h2 class="text-2xl sm:text-3xl">{{ $title }}</h2>
        @if ($href)
            <a href="{{ $href }}" class="font-bold text-hydrangea underline underline-offset-4 hover:text-ink">{{ $more }}</a>
        @endif
    </div>
    {{ $slot }}
</section>
