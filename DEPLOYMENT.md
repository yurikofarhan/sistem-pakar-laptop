# Deployment — Laravel + Railway + Neon

## Arsitektur

- **Railway:** satu app service menjalankan Laravel, Inertia/Vue, dan asset Vite yang dibundel. Aplikasi ini bukan frontend SPA mandiri; jangan deploy `npm run build` ke Vercel sebagai pengganti Laravel.
- **Neon:** PostgreSQL eksternal.
- **Vercel:** tidak dipakai untuk konfigurasi ini. Pemakaian Vercel membutuhkan pemisahan/refactor frontend dari Inertia dan Laravel.
- Worker dan scheduler Railway belum diperlukan oleh fitur saat ini. Tambahkan service terpisah bila aplikasi mulai memproses queue atau jadwal.

## Konfigurasi Railway

Buat satu project dengan satu service aplikasi dari repository. Railway memakai `Dockerfile` di root. Service melayani HTTP pada port `8080`; health check menggunakan `/up`.

Atur **Pre-Deploy Command** pada Railway:

```sh
php artisan migrate --force
```

Migrasi dijalankan sebelum release aktif. Jangan jalankan seeder admin atau seeder demo otomatis di production. Buat akun admin melalui prosedur terkontrol.

Set environment variables berikut di Railway. Jangan simpan secret di Git:

```ini
APP_NAME="Sistem Pakar Laptop"
APP_ENV=production
APP_DEBUG=false
APP_KEY=<generated Laravel key>
APP_URL=https://<Railway public domain>
LOG_CHANNEL=stderr
TRUSTED_PROXIES=*

DB_CONNECTION=pgsql
DB_URL=<Neon connection string>
DB_POOLED=true
DB_DIRECT_HOST=<Neon direct host>
DB_DIRECT_PORT=5432
DB_DIRECT_USERNAME=<Neon username>
DB_DIRECT_PASSWORD=<Neon password>
DB_DIRECT_SSLMODE=require

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Gunakan pooled Neon connection string di `DB_URL` untuk request aplikasi; gunakan host direct Neon di `DB_DIRECT_HOST` agar migrasi bekerja dengan koneksi transaction pooler. Pastikan connection string memiliki TLS (`sslmode=require`). Jika memilih direct connection saja dan tidak memakai pooler, set `DB_POOLED=false` dan `DB_URL` ke direct connection string.

Generate `APP_KEY` secara lokal dengan `php artisan key:generate --show`, lalu masukkan hasilnya sebagai Railway secret. Jangan commit atau membagikan key. Aktifkan Railway public networking untuk app service.

## Persistent file storage

Container filesystem bersifat ephemeral. Jangan mengandalkan upload file lokal bertahan setelah redeploy atau restart. Saat ini `FILESYSTEM_DISK=local` sesuai konfigurasi aplikasi, tetapi file upload production perlu object storage persisten sebelum fitur upload digunakan untuk data yang harus dipertahankan.

## Neon PostgreSQL

1. Buat database/branch production di Neon.
2. Salin pooled connection string dan direct host dari Neon dashboard.
3. Masukkan nilainya hanya ke Railway variables/secrets sesuai tabel di atas.
4. Jalankan migrasi melalui Railway pre-deploy command.
5. Jangan jalankan `migrate:fresh` pada database production.

## Verifikasi sebelum deploy

Jalankan lokal:

```sh
composer install
npm ci
npm run build
php artisan test
npm run test:js
```

Sebelum production, uji migrasi terhadap database PostgreSQL non-production. Setelah deploy, periksa `/up`, log Railway, login, sesi, upload bila dipakai, dan koneksi database. Pastikan `APP_DEBUG=false` dan tidak ada secret di repository.
