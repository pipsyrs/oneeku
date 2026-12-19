<div>
    <div class="flex flex-wrap gap-3">
        <input type="search" wire:model.live.debounce.350ms="q" maxlength="100" placeholder="Cari judul" aria-label="Cari judul" class="field max-w-xs">
        <select wire:model.live="tampil" aria-label="Tampilkan" class="field max-w-56">
            <option value="">Semua anime</option>
            <option value="tanpa-episode">Tanpa episode</option>
            <option value="tersembunyi">Disembunyikan</option>
            <option value="unggulan">Unggulan beranda</option>
        </select>
        @can('create', App\Models\Anime::class)<a href="{{ route('dash.anime.create') }}" class="btn btn-primary sm:ml-auto">Tambah anime</a>@endcan
    </div>

    <div wire:loading.class="opacity-50" class="mt-6 overflow-x-auto rounded-xl bg-paper transition-opacity">
        <table class="w-full min-w-[46rem] text-left">
            <thead><tr class="border-b-2 border-ink">
                @foreach (['Judul', 'Status', 'Episode', 'IMDb', 'Di situs'] as $column)<th scope="col" class="px-4 py-3">{{ $column }}</th>@endforeach
                <th scope="col" class="px-4"><span class="sr-only">Aksi</span></th>
            </tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($animes as $anime)
                    <tr wire:key="{{ $anime->id }}">
                        <th scope="row" class="flex items-center gap-3 px-4 py-2.5">
                            <img src="{{ $anime->cover_url }}" alt="" width="36" height="50" loading="lazy" class="h-12 w-9 shrink-0 rounded object-cover">
                            <span class="line-clamp-2 max-w-sm">{{ $anime->title }}</span>
                        </th>
                        <td class="px-4">{{ $anime->status?->label() }}</td>
                        <td class="px-4 tabular-nums">{{ $anime->episodes_count }}{{ $anime->episodes_total ? ' dari '.$anime->episodes_total : '' }}</td>
                        <td class="px-4 tabular-nums">{{ $anime->imdb_rating ?? 'Belum ada' }}</td>
                        <td class="px-4">
                            @can('update', $anime)
                                <button type="button" wire:click="togglePublished('{{ $anime->id }}')" class="min-h-11 cursor-pointer underline">{{ $anime->is_published ? 'Tampil' : 'Disembunyikan' }}<span class="sr-only">, ubah untuk {{ $anime->title }}</span></button>
                            @else
                                {{ $anime->is_published ? 'Tampil' : 'Disembunyikan' }}
                            @endcan
                        </td>
                        <td class="px-4 text-right">@can('update', $anime)<a href="{{ route('dash.anime.edit', $anime) }}" class="font-bold text-hydrangea underline">Edit<span class="sr-only"> {{ $anime->title }}</span></a>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8">Tidak ada anime yang cocok dengan pencarian ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $animes->links('components.pagination') }}</div>
</div>
