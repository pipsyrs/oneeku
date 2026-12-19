<section class="panel">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl">Episode</h2>
        <div class="flex flex-wrap gap-3">
            @can('create', App\Models\Episode::class)<button type="button" wire:click="create" class="btn btn-quiet">Tambah episode</button>@endcan
            @can('sync', App\Models\Episode::class)
                <button type="button" wire:click="sync" wire:loading.attr="disabled" wire:target="sync" class="btn btn-primary disabled:opacity-60"><span wire:loading.remove wire:target="sync">Sinkronkan episode</span><span wire:loading wire:target="sync">Menyinkronkan…</span></button>
            @endcan
        </div>
    </div>
    <p class="mt-3 max-w-prose text-sm text-ink-soft">Sinkronisasi menambah, memperbarui, dan menghapus episode otomatis sesuai playlist YouTube. Episode manual tidak diubah.</p>
    @error('sync')<p role="alert" class="mt-3 font-bold text-rose">{{ $message }}</p>@enderror

    @if ($editing !== null)
        <form wire:submit="save" class="mt-5 grid gap-5 rounded-lg border-2 border-ink p-4 sm:grid-cols-2 sm:p-5">
            <h3 class="font-bold sm:col-span-2">{{ $editing ? "Edit episode {$number}" : 'Episode baru' }}</h3>
            <x-input name="number" label="Nomor episode" type="number" min="1" max="9999" required />
            <x-select name="provider" label="Sumber video" :options="App\Enums\VideoProvider::cases()" />
            <div class="sm:col-span-2"><x-input name="source" label="URL video" maxlength="500" required hint="URL YouTube, atau URL https ke file .mp4/.webm yang boleh kamu tayangkan." /></div>
            <x-input name="title" label="Judul episode (opsional)" maxlength="255" />
            <x-input name="credit" label="Pemilik video (opsional)" maxlength="255" />
            <div class="flex gap-3 sm:col-span-2">
                <button class="btn btn-primary">{{ $editing ? 'Simpan episode' : 'Tambah episode' }}</button>
                <button type="button" wire:click="close" class="btn btn-quiet">Batal</button>
            </div>
        </form>
    @else
        <form wire:submit="import" class="mt-5 flex flex-wrap items-start gap-3 rounded-lg bg-mist p-4">
            <div class="min-w-60 flex-1"><x-input name="playlist" label="Tambah playlist YouTube" maxlength="300" required hint="Untuk playlist yang belum tercatat di AniList. Nomor episode dibaca dari judul video." /></div>
            <button class="btn btn-primary sm:mt-7"><span wire:loading.remove wire:target="import">Impor playlist</span><span wire:loading wire:target="import">Mengimpor…</span></button>
        </form>
    @endif

    <ul class="mt-4 divide-y divide-line">
        @forelse ($episodes as $episode)
            <li wire:key="{{ $episode->id }}" class="flex flex-wrap items-center gap-x-5 gap-y-1 py-1.5">
                <span class="w-24 font-bold">Episode {{ $episode->number }}</span>
                <span class="min-w-0 flex-1 truncate text-ink-soft">{{ $episode->title ?? $episode->credit ?? $episode->provider->label() }}</span>
                <span class="text-sm text-ink-soft">{{ $episode->playlist_id ? 'Otomatis' : 'Manual' }}</span>
                @can('update', $episode)<button type="button" wire:click="edit('{{ $episode->id }}')" class="min-h-9 cursor-pointer font-bold text-hydrangea underline">Edit</button>@endcan
                @can('delete', $episode)<button type="button" wire:click="delete('{{ $episode->id }}')" wire:confirm="Hapus episode {{ $episode->number }}?{{ $episode->playlist_id ? ' Sinkronisasi berikutnya akan menambahkannya lagi selama videonya masih ada di playlist.' : '' }}" class="min-h-9 cursor-pointer font-bold text-rose underline">Hapus</button>@endcan
            </li>
        @empty
            <li class="py-4">Belum ada episode. Sinkronkan, impor playlist, atau tambah satu per satu.</li>
        @endforelse
    </ul>
</section>
