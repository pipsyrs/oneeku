<div>
    @if ($editing === null)
        @can('create', App\Models\User::class)<button type="button" wire:click="create" class="btn btn-primary">Tambah pengguna</button>@endcan
    @else
        <form wire:submit="save" class="panel max-w-3xl">
            <h2 class="text-xl">{{ $target ? 'Edit pengguna' : 'Pengguna baru' }}</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <x-input name="name" label="Nama" maxlength="255" required />
                <x-input name="email" label="Email" type="email" maxlength="255" autocomplete="off" required />
                <x-input name="password" label="Password" type="password" autocomplete="new-password" :required="! $target" :hint="$target ? 'Kosongkan jika tidak diganti. Minimal 12 karakter.' : 'Minimal 12 karakter.'" />
                @if (! $target || auth()->user()->can('changeAccess', $target))
                    <x-select name="role" label="Role" :options="array_reverse(App\Enums\Role::cases())" />
                    <x-toggle name="is_active" label="Akun aktif" hint="Akun nonaktif langsung keluar dan tidak bisa masuk." />
                @else
                    <p class="self-center text-ink-soft">Role dan status akunmu sendiri tidak bisa diubah, supaya selalu ada superadmin.</p>
                @endif
            </div>
            <div class="mt-6 flex flex-wrap gap-3">
                <button class="btn btn-primary">{{ $target ? 'Simpan pengguna' : 'Tambah pengguna' }}</button>
                <button type="button" wire:click="close" class="btn btn-quiet">Batal</button>
                @if ($target)
                    @can('delete', $target)<button type="button" wire:click="delete('{{ $target->id }}')" wire:confirm="Hapus akun {{ $target->name }}?" class="btn btn-danger sm:ml-auto">Hapus pengguna</button>@endcan
                @endif
            </div>
        </form>
    @endif

    <div class="mt-6 overflow-x-auto rounded-xl bg-paper">
        <table class="w-full min-w-[40rem] text-left">
            <thead><tr class="border-b-2 border-ink">
                @foreach (['Nama', 'Email', 'Role', 'Status'] as $column)<th scope="col" class="px-4 py-3">{{ $column }}</th>@endforeach
                <th scope="col" class="px-4"><span class="sr-only">Aksi</span></th>
            </tr></thead>
            <tbody class="divide-y divide-line">
                @foreach ($users as $user)
                    <tr wire:key="{{ $user->id }}">
                        <th scope="row" class="px-4 py-3">{{ $user->name }}</th>
                        <td class="px-4">{{ $user->email }}</td>
                        <td class="px-4">{{ $user->role->label() }}</td>
                        <td class="px-4">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 text-right">@can('update', $user)<button type="button" wire:click="edit('{{ $user->id }}')" class="min-h-11 cursor-pointer font-bold text-hydrangea underline">Edit<span class="sr-only"> {{ $user->name }}</span></button>@endcan</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $users->links('components.pagination') }}</div>
</div>
