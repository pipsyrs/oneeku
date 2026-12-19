# Oneeku

Situs streaming anime: katalog, jadwal tayang, rating IMDb, dan pemutar episode dari kanal resmi.
Laravel 12, Livewire 4, Tailwind 4, MySQL/MariaDB. Dashboard dibuat manual.

## Sumber data

| Data | Sumber | Key |
|---|---|---|
| Katalog, jadwal, genre, poster | AniList GraphQL | Tidak perlu |
| Pemetaan AniList ke IMDb | arm.haglund.dev (tidak resmi) | Tidak perlu |
| Rating dan jumlah suara | Dataset harian resmi IMDb | Tidak perlu |
| Video | Playlist YouTube resmi (Muse Asia, Muse Indonesia, Ani-One Asia) | Opsional |

Tanpa `YOUTUBE_API_KEY`, hanya 15 video pertama tiap playlist yang terbaca. Key gratis dibuat di Google Cloud Console (YouTube Data API v3).
Dataset IMDb dan API AniList gratis untuk pemakaian nonkomersial. Periksa syaratnya sebelum memasang iklan atau langganan.

## Menjalankan secara lokal

Butuh PHP 8.2+ dengan `pdo_mysql`, Composer, Node 20+, dan MySQL/MariaDB.

```bash
composer install
npm install
cp .env.example .env            # lalu isi DB_*
php artisan key:generate
php artisan migrate --seed      # akun + katalog, password tampil di terminal
composer run dev                # Laravel, Vite, dan penjadwal sekaligus
```

Seeder membuat `superadmin@oneeku.test` dan `admin@oneeku.test`. Passwordnya acak, atau diambil dari `SEED_PASSWORD` di `.env`.

`composer run dev` (sama dengan `npm run dev`) memakai `concurrently`. Tekan Ctrl+C sekali untuk menghentikan semuanya.

## Dashboard

Alamatnya `/oneeku-dash`. Semua role memakai komponen Livewire dan halaman yang sama (`app/Livewire/Dash`); bedanya hanya di `app/Policies`.

| Aksi | Admin | Superadmin |
|---|---|---|
| Tambah dan edit anime | Ya | Ya |
| Hapus anime | Tidak | Ya |
| Kelola episode | Ya | Ya |
| Sinkronkan episode | Ya | Ya |
| Pengaturan jadwal otomatis | Tidak | Ya |
| Kelola pengguna | Tidak | Ya |

### Sinkronisasi episode

Tombol **Sinkronkan semua episode** ada di Ringkasan, dan **Sinkronkan episode** di halaman tiap anime. Keduanya menambah, memperbarui, dan menghapus episode sesuai playlist YouTube.

- Episode manual, atau yang pernah diedit di dashboard, tidak diubah.
- Penghapusan hanya terjadi jika isi playlist terbaca lengkap. Tanpa `YOUTUBE_API_KEY`, playlist berisi 15 video atau lebih tidak pernah memicu penghapusan.
- Jadwal otomatisnya diatur superadmin di **Pengaturan**: dari setiap jam sampai setiap minggu, dengan jam dan zona waktu sendiri.
- Versi terminalnya: `php artisan episodes:sync --all`.

Role baru: tambahkan case di `app/Enums/Role.php`, lalu atur haknya di policy.

`robots.txt` hanya menyebut `/admin` sebagai pengecoh. Alamat asli tidak ditulis di sana, tetapi setiap responsnya membawa header `X-Robots-Tag: noindex`.

## Production dengan Docker

Docker hanya menjalankan website beserta jadwal sinkronisasinya. Database tetap di luar, sesuai `DB_*` di `.env`.

1. Di `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-kamu`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=127.0.0.1`, dan `DB_*`.
2. `docker compose up -d --build`
3. `docker compose exec web php artisan user:superadmin email@kamu.com`
4. Isi katalog pertama kali: `docker compose exec web php artisan anime:sync --pages=3`, lalu `imdb:sync` dan `episodes:sync`.

Container mendengarkan di `WEB_LISTEN` (bawaan `http://127.0.0.1:8080`). Arahkan reverse proxy (Nginx/Caddy) ke alamat itu untuk HTTPS.
Migrasi database dijalankan otomatis setiap container dimulai.

## Pengujian

Buat database kosong `oneeku_test` dengan user yang sama seperti di `.env`, lalu:

```bash
php artisan test
```
