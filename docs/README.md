# Dokumentasi RancangHub

Dokumentasi teknis fitur-fitur yang telah diimplementasikan pada proyek **RancangHub**.

## Ringkasan Stack Teknologi

| Komponen | Paket / Versi |
| --- | --- |
| Backend Framework | Laravel Framework `^13.17` (PHP `^8.3`, runtime PHP `8.4`) |
| SPA Bridge | `inertiajs/inertia-laravel` `^3.8` & `@inertiajs/vue3` `^3.11.0` |
| Frontend UI | `vue` `^3.5.46`, `@vitejs/plugin-vue` `^6.0.11`, `vite` `^8.0.0` |
| Styling & Template | Tailwind CSS `^4.0.0` (`@tailwindcss/vite`) + Template Admin **Farol** |
| RBAC | `spatie/laravel-permission` `^8.5` |
| Pengujian & Formatter | PHPUnit `^12.5.12`, Laravel Pint `^1.27` |

## Daftar Dokumentasi Fitur

1. [Template Farol, Vue 3, & Inertia.js](template-and-frontend.md) — Instalasi template Farol, Vite + Vue 3, Inertia middleware, layout dashboard/auth, dark mode, serta helper UI.
2. [Autentikasi (Login & Logout)](authentication.md) — Alur login, proteksi route, rate limiting, middleware `EnsureUserIsActive`, dukungan reverse proxy HTTPS, dan pengujian.
3. [User Management (User, Role, Permission)](user-management.md) — Skema database, arsitektur Repository-Service, endpoint CRUD, validasi, proteksi akun/role superadmin, antarmuka Vue, serta seeder.
4. [Deployment Docker](docker-deployment.md) — Multi-stage `Dockerfile`, orkestrasi `docker-compose.yml`, konfigurasi Nginx & PHP-FPM, script `deploy.sh`, dan langkah deploy di server.

## Menjalankan Lokal & Pengujian

```sh
# Terminal 1: Server Laravel
php artisan serve --port=8000

# Terminal 2: Vite dev server (atau `npm run build` untuk aset produksi)
npm run dev

# Seeding akun & role default
php artisan db:seed

# Menjalankan seluruh unit & feature test (34 tests)
php artisan test --compact
```
