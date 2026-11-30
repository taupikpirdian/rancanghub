# Deployment Docker

Konfigurasi containerisasi aplikasi mengadopsi arsitektur multi-stage build dan orkestrasi Compose dari repositori `garuda-multi-valasindo`, disesuaikan untuk berjalan mandiri pada **RancangHub**.

---

## 1. Struktur File Docker

- **`Dockerfile`**: Multi-stage build dengan 3 target:
  1. `assets` (`node:26-bookworm-slim`, `--platform=$BUILDPLATFORM`): Menjalankan `npm ci --prefer-offline` (dengan BuildKit cache `/root/.npm`) lalu `npm run build` untuk menghasilkan `public/build/`.
  2. `app` (`php:8.5.12-fpm-bookworm`): Memasang ekstensi PHP (`pdo_mysql`, `pdo_sqlite`, `mbstring`, `bcmath`, `intl`, `zip`, `pcntl`, `gd`), Composer 2 (`--no-dev`), menyalin kode aplikasi dan hasil build Vite, membuat symlink `public/storage`, mengatur permission `www-data` untuk `storage` & `bootstrap/cache`, memasang `docker/php.ini` dan `docker/entrypoint.sh`, lalu menjalankan `php-fpm` pada port `9000`.
  3. `web` (`nginx:stable-alpine`): Memasang `docker/nginx.conf` dan aset publik dari stage `app`, expose port `80`.
- **`docker-compose.yml`**: Menjalankan 3 service dengan 1 volume persisten `app_storage`:
  - `app`: PHP-FPM (`target: app`), membaca `${DOCKER_ENV_FILE:-.env}`, mount `app_storage:/var/www/storage`, healthcheck TCP port `9000`.
  - `queue`: Image `app` menjalankan `php artisan queue:work --sleep=3 --tries=3 --timeout=60 --max-time=3600` (`init: true`, `stop_grace_period: 90s`), menunggu `app` healthy.
  - `nginx`: Web server (`target: web`), mapping port `${DOCKER_HTTP_PORT:-8000}:80`, mount `app_storage:/var/www/storage:ro`, healthcheck HTTP `http://127.0.0.1/up`.
- **`docker/entrypoint.sh`**: Memastikan direktori `storage/*` dan `bootstrap/cache` ada, membuat file SQLite otomatis (default `/var/www/storage/app/database.sqlite`) bila `DB_CONNECTION=sqlite`, dan menyetel ownership `www-data`.
- **`docker/nginx.conf`**: Proxy PHP ke `app:9000` (dengan `HTTP_PROXY ""`), memblokir akses langsung file `.php` lain dan dotfiles, batas upload `50M`, dan caching immutable 1 tahun untuk `/build/`.
- **`docker/php.ini`**: Pengaturan produksi (`expose_php = Off`, `display_errors = Off`, `log_errors = On` ke stderr, `memory_limit = 256M`, `upload_max_filesize = 50M`, `post_max_size = 50M`, `opcache.enable = 1`, `opcache.validate_timestamps = 0`).
- **`.dockerignore`**: Mengecualikan `.git`, `node_modules`, `vendor`, `.env`, `public/build`, `storage`, `tests`, `docs`, dan file database lokal dari build context.
- **`deploy.sh`**: Script deploy otomatis yang memvalidasi keberadaan `.env` dan `APP_KEY=base64:...`, menjalankan `docker compose build --pull`, migrasi database (`php artisan migrate --force`), dan menyalakan service dengan `--wait`.
- **`.env.example`**: Menyertakan referensi konfigurasi termasuk `DOCKER_HTTP_PORT=8000` dan catatan `DB_DATABASE=/var/www/storage/app/database.sqlite` untuk volume persisten Docker.

---

## 2. Langkah Deployment di Server

```sh
# 1. Salin konfigurasi environment & buat APP_KEY
cp .env.example .env
# Sesuaikan APP_ENV=production, APP_DEBUG=false, APP_URL, serta:
# DB_DATABASE=/var/www/storage/app/database.sqlite
php artisan key:generate

# 2. Build image, jalankan migrasi, dan nyalakan container
sh deploy.sh

# 3. (Opsional, deployment pertama) Seed role, permission, dan user awal
docker compose exec app php artisan db:seed --force
```

---

## 3. Operasional Harian

```sh
# Cek status & log container
docker compose ps
docker compose logs --tail=100 app queue nginx

# Menghentikan container tanpa menghapus volume app_storage
docker compose down
```

> [!IMPORTANT]
> Pertahankan nilai `APP_KEY` yang sama antar deployment dan jangan menjalankan `docker compose down -v` di server produksi karena akan menghapus volume `app_storage` (tempat database SQLite dan file unggahan tersimpan).
