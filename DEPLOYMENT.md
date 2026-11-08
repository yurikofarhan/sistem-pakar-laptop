# Deployment Guide — Sistem Pakar Laptop

Dokumen ini menjelaskan variabel environment dan langkah deployment untuk
production. Arsitektur target: **frontend di Vercel, backend Laravel di
Railway, database PostgreSQL di Neon**.

> **Penting:** Jangan pernah menuliskan nilai secret asli (password, `APP_KEY`,
> `DB_PASSWORD`, token) ke dalam dokumentasi atau commit.

---

## 1. Arsitektur

- **Frontend (Vercel / Node-only platform):** Laravel tidak bisa berjalan di
  Vercel karena membutuhkan PHP runtime. Hanya halaman statis Vue (hasil
  `npm run build` saja yang bisa ditaruh di sana — membutuhkan refactor besar
  untuk memisahkan SPA dari backend).
- **Backend (Railway / Render / Forge):** Laravel + PHP 8.4+, serving REST API
  dan halaman web Inertia.
- **Database: Neon (PostgreSQL).**

Rekomendasi: satu monorepo dideploy ke Railway (backend + frontend
ter-serve sekaligus). Vercel untuk frontend terpisah hanya jika benar-benar
membutuhkan SPA statis.

---

## 2. Variabel Environment (Production)

Semua variabel wajib di-set di platform host backend:

| Variabel | Contoh | Keterangan |
|---|---|---|
| `APP_ENV` | `production` | Mode production |
| `APP_DEBUG` | `false` | Wajib `false` — menyembunyikan stack trace & env |
| `APP_KEY` | *(generate)* | `php artisan key:generate`. **Wajib generate ulang**, jangan pakai key development |
| `APP_URL` | `https://api.railway.app` | URL publik backend |
| `FRONTEND_URL` | `https://frontend.vercel.app` | Origin frontend untuk CORS (tanpa trailing slash) |
| `TRUSTED_PROXIES` | `*` | IP proxy/load balancer Railway. `*` mempercayai semua proxy (hanya production). Kosongkan di local |
| `DB_CONNECTION` | `pgsql` | Koneksi PostgreSQL Neon |
| `DB_HOST` | *(dari Neon)* | Host Neon, contoh `ep-xxx.us-east-1.aws.neon.tech` |
| `DB_PORT` | `5432` | Port Neon |
| `DB_DATABASE` | *(dari Neon)* | Nama database Neon |
| `DB_USERNAME` | *(dari Neon)* | User database Neon |
| `DB_PASSWORD` | *(dari Neon)* | Password database Neon |
| `SESSION_DRIVER` | `database` | Sesi web (Inertia) |
| `CACHE_STORE` | `database` | Rate limiter & cache bersama |
| `QUEUE_CONNECTION` | `database` | Antrian (jika dipakai) |

Catatan:

- **CORS:** saat `FRONTEND_URL` di-set, `config/cors.php` mengizinkan origin
  tersebut. Jangan pakai wildcard `*` di production. `supports_credentials`
  bernilai `false` — konsisten dengan auth Bearer Token (Sanctum) yang tidak
  butuh cookie.
- **Trusted proxy:** saat `TRUSTED_PROXIES` aktif, `X-Forwarded-For` dan
  `X-Forwarded-Proto` dipercaya sehingga `request()->ip()` membaca IP client
  asli dan HTTPS terdeteksi benar. Konfigurasi ada di `bootstrap/app.php`
  (`$middleware->trustProxies(...)`). Tanpa var ini di Railway, semua request
  terlihat berasal dari IP proxy yang sama (efek rate limiting salah).
- **Neon + Railway:** gunakan koneksi pooled Neon (`-pooler`) untuk menghindari
  kehabisan koneksi, dan aktifkan TLS (Railway menanganinya lewat `sslmode`).
  Set `APP_ENV=production` agar Neon menjalankan pagination/limit dengan benar.

---

## 3. Build & Deploy (Railway)

Proses deploy via Dockerfile atau `railway up`. Perintah inti:

```bash
# 1. Install dependency production (tanpa dev)
composer install --no-dev --optimize-autoloader

# 2. Install frontend dependencies
npm ci

# 3. Build asset frontend (dipanggil Blade/Inertia)
npm run build

# 4. Jalankan migrasi (jangan menggunakan seed admin otomatis)
php artisan migrate --force
```

Poin penting:

- **Jangan jalankan seed admin otomatis.** Infrastruktur seeder lama
  (`ExampleDataSeeder`) hanyalah example dan tidak dipakai. Pembuatan admin
  production harus melalui mekanisme yang aman & terverifikasi secara manual —
  jangan memicu seeding otomatis tanpa memeriksa mekanismenya.
- Setelah deploy, jalankan ulang cache:
  ```bash
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```

---

## 4. Check: Siap Deploy?

- [ ] `APP_DEBUG=false`, `APP_ENV=production`
- [ ] `APP_KEY` diregenerate (bukan key dev)
- [ ] `FRONTEND_URL` = origin frontend
- [ ] `TRUSTED_PROXIES=*` (Railway)
- [ ] Kredensial Neon benar (DB_*)
- [ ] `php artisan migrate --force` berhasil
- [ ] Rate limiter & CORS teruji di production URL
