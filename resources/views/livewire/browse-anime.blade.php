@php
    $selects = [
        'genre' => ['Genre', $genres->pluck('name', 'slug')],
        'format' => ['Format', collect(App\Enums\AnimeFormat::cases())->mapWithKeys(fn ($f) => [$f->value => $f->label()])],
        'status' => ['Status', collect(App\Enums\AnimeStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])],
        'tahun' => ['Tahun', $years->mapWithKeys(fn ($y) => [$y => $y])],
    ];
@endphp
<div class="wrap pt-8">
    <h1 class="text-3xl sm:text-4xl">{{ $heading }}</h1>

    <div class="mt-6 grid grid-cols-2 items-end gap-3 md:grid-cols-4 lg:grid-cols-[1.4fr_repeat(5,1fr)_auto]">
        <label class="col-span-2 block text-sm font-bold md:col-span-4 lg:col-span-1">Judul
            <input type="search" wire:model.live.debounce.350ms="q" maxlength="100" placeholder="Ketik judul" class="field mt-1 text-base font-normal">
        </label>
        @foreach ($selects as $name => [$label, $options])
            <label class="block text-sm font-bold">{{ $label }}
                <select wire:model.live="{{ $name }}" class="field mt-1 text-base font-normal">
                    <option value="">Semua</option>
                    @foreach ($options as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <label class="block text-sm font-bold">Urutkan
            <select wire:model.live="urut" class="field mt-1 text-base font-normal">
                @foreach (App\Models\Anime::SORTS as $key => [, $label])
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex min-h-11 items-center gap-2 font-bold">
            <input type="checkbox" wire:model.live="tonton" class="size-5 accent-rose"> Bisa ditonton
        </label>
    </div>

    <p role="status" class="mt-6 text-ink-soft">{{ Number::format($animes->total(), locale: 'id') }} judul</p>

    <div wire:loading.class="opacity-50" class="transition-opacity">
        @if ($animes->isEmpty())
            <div class="panel mt-4">
                <p class="font-bold">Tidak ada anime yang cocok.</p>
                <p class="mt-1">Kurangi filter atau coba judul dalam bahasa Jepang (romaji) maupun Inggris.</p>
                <button type="button" wire:click="clear" class="btn btn-primary mt-4">Hapus semua filter</button>
            </div>
        @else
            <div class="mt-4 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($animes as $anime)
                    <x-poster :anime="$anime" heading="h2" wire:key="{{ $anime->id }}" />
                @endforeach
            </div>
        @endif
    </div>
    <div class="mt-10">{{ $animes->links('components.pagination') }}</div>
</div>
