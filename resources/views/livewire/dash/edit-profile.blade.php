<form wire:submit="save" class="panel max-w-xl space-y-5">
    <x-input name="name" label="Nama" maxlength="255" required />
    <x-input name="password" label="Password baru" type="password" autocomplete="new-password" hint="Kosongkan jika tidak diganti. Minimal 12 karakter. Perangkat lain akan keluar." />
    <x-input name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" />
    <x-input name="current_password" label="Password saat ini" type="password" autocomplete="current-password" hint="Wajib diisi saat mengganti password." />
    <button class="btn btn-primary">Simpan profil</button>
</form>
