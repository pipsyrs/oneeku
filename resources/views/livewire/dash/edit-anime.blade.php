<div class="grid items-start gap-8 xl:grid-cols-[minmax(0,1fr)_24rem]">
    <livewire:dash.episode-manager :$anime />

    <div class="space-y-8">
        <form wire:submit="save" class="panel space-y-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl">Detail</h2>
                <a href="{{ route('anime.show', $anime) }}" class="font-bold text-hydrangea underline">Lihat di situs</a>
            </div>
            <x-toggle name="is_published" label="Tampilkan di situs" />
            <x-toggle name="is_featured" label="Unggulkan di beranda" hint="Lima anime unggulan terpopuler tampil di bagian atas." />
            <x-input name="imdb_id" label="ID IMDb" maxlength="12" :hint="$anime->imdb_rating ? 'Rating saat ini '.$anime->imdb_rating.'.' : 'Rating muncul setelah sinkronisasi harian.'" />
            <div>
                <label for="synopsis" class="font-bold">Sinopsis</label>
                <textarea id="synopsis" wire:model="synopsis" rows="10" maxlength="10000" class="field mt-1"></textarea>
                @error('synopsis')<p class="mt-1 font-bold text-rose">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primary w-full">Simpan perubahan</button>
        </form>

        @can('delete', $anime)
            <div class="panel">
                <p>Semua episode ikut terhapus. Anime populer bisa muncul lagi saat sinkronisasi; sembunyikan saja jika tidak ingin tampil.</p>
                <button type="button" wire:click="delete" wire:confirm="Hapus anime ini beserta semua episodenya?" class="btn btn-danger mt-2 -ml-5">Hapus anime</button>
            </div>
        @endcan
    </div>
</div>
