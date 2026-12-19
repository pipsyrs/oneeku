<x-layout title="Daftarku" description="Anime yang kamu simpan dan terakhir kamu tonton." noindex>
    <div class="wrap pt-8">
        <h1 class="text-3xl sm:text-4xl">Daftarku</h1>
        <p class="mt-3 max-w-prose">Daftar ini tersimpan di browser ini saja, tanpa akun. Menghapus data browser akan menghapusnya juga.</p>
    </div>

    <x-section title="Disimpan" data-shelf="list">
        <div data-empty class="panel">
            <p class="font-bold">Belum ada anime yang disimpan.</p>
            <p class="mt-1">Buka halaman anime, lalu pilih “Simpan ke Daftarku”.</p>
            <a href="{{ route('anime.index') }}" class="btn btn-primary mt-4">Jelajahi anime</a>
        </div>
        <ul data-items class="flex flex-wrap gap-x-4 gap-y-8"></ul>
        <x-shelf-item />
    </x-section>

    <x-section title="Terakhir ditonton" data-shelf="history" hidden>
        <ul data-items class="scroller"></ul>
        <x-shelf-item />
    </x-section>
</x-layout>
