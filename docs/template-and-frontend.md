# Template Farol, Vue 3, & Inertia.js

Aplikasi menggunakan **Vue 3** dengan **Inertia.js** sebagai bridge ke Laravel serta template admin **Farol** (diadaptasi dari repositori `garuda-multi-valasindo`).

---

## 1. Konfigurasi Build & Entrypoint

- **Vite (`vite.config.js`)**: Mengaktifkan plugin `laravel-vite-plugin`, `@vitejs/plugin-vue` (dengan `transformAssetUrls`), dan `@tailwindcss/vite`, serta bundling font `Instrument Sans` melalui Bunny Fonts.
- **Root Blade (`resources/views/app.blade.php`)**:
  - Memuat `@fonts`, `@vite(['resources/css/app.css', 'resources/js/app.js'])`, `<x-inertia::head />`, dan `<x-inertia::app />`.
  - Menyertakan script inline sebelum render untuk membaca `localStorage.getItem('farol_theme')` dan memasang atribut tema (`data-theme`, `sidebar-dark-light-data-theme`, `header-dark-light-data-theme`, `footer-dark-light-data-theme`, dan class `.dark`) guna mencegah flicker saat mode gelap aktif.
  - Menyediakan `#app-loading-screen` khusus pada blok `@auth`.
- **Entrypoint JS (`resources/js/app.js`)**:
  - Menginisialisasi `installUnsavedHistoryGuard()`.
  - Menjalankan `createInertiaApp` dengan `resolvePageComponent('./pages/${name}.vue', import.meta.glob('./pages/**/*.vue'))` dan menghapus `#app-loading-screen` setelah mount.
- **Konfigurasi Inertia (`config/inertia.php`)**: Lokasi komponen halaman diatur ke `resource_path('js/pages')`.

---

## 2. Aset Template & Stylesheet

- **`public/assets/`**: Berisi aset statis template Farol (`css/`, `fonts/`, `images/`, `js/`, `scss/`), termasuk `style.css`, `remixicon.css`, `flaticon.css`, `sidebar-menu.css`, `apexcharts.css`, `bootstrap.bundle.min.js`, `feather.min.js`, `data-table.js`, dan `sweetalert.js`.
- **`resources/css/app.css`**: Mengimpor Tailwind CSS v4 dengan `@custom-variant dark (&:where(.dark, .dark *));`.
- **`resources/css/dashboard.css`**: Grid dashboard (`.dashboard-grid`, `.summary-grid`, `.panel`) serta override gaya dark mode untuk header, sidebar, dan footer.
- **`resources/css/data-tables.css`**: Gaya tabel seragam (`.gv-data-table`) untuk mode terang dan gelap.

---

## 3. Layout & Komponen Shared

### Layout
- **`resources/js/layouts/DashboardLayout.vue`**:
  - Memuat stylesheet Farol via `<Head>` serta memuat `/assets/js/bootstrap.bundle.min.js` dan `/assets/js/feather.min.js` secara dinamis lewat `loadDashboardScript()`.
  - Mengatur state `sidebarToggled`, pencarian menu dari navbar ke `DashboardSidebar`, serta backdrop mobile.
- **`resources/js/layouts/AuthLayout.vue`**: Layout ringan untuk halaman autentikasi dengan stylesheet `remixicon.css`.

### Komponen Shared (`resources/js/components/shared/`)
- **`DashboardSidebar.vue`**:
  - Menampilkan brand (`page.props.appName`), menu utama **Dashboard** (`/`), serta grup menu **User Management** (`Users`, `Role`, `Permission`) yang hanya tampil jika `page.props.auth?.canManageUserManagement` bernilai `true`.
  - Mendukung collapse/expand di desktop (lebar `80px` dengan hover expand ke `300px`), drawer pada layar `< 1200px`, pencarian menu via `searchMenu()`, ikon Feather, dan footer user (`Log Out` / `Masuk`).
- **`DashboardNavbar.vue`**:
  - Menyediakan tombol toggle sidebar, kotak pencarian menu, popover notifikasi, tombol toggle mode terang/gelap (`farol_theme` pada `localStorage`), jam & tanggal real-time (`id-ID`), serta dropdown profil (`Dashboard`, `Users` untuk superadmin, dan `Log Out` / `Masuk`).
- **`DashboardFooter.vue`**: Menampilkan footer hak cipta dinamis berdasarkan `page.props.appName`.

---

## 4. Shared Props Inertia (`app/Http/Middleware/HandleInertiaRequests.php`)

Setiap response Inertia membawa prop global berikut:

- `appName`: nilai `config('app.name')`.
- `flash`: lazy closure untuk `success`, `error`, `warning`, dan `info`.
- `auth`:
  - `user`: `id`, `name`, `email` dari user login (`null` jika guest).
  - `isSuperAdmin`, `canManagePermissions`, `canManageRoles`, `canManageUserManagement`, `canManageUsers`.
- `navigation`: route relatif untuk `home`, `about`, `login`, `logout`, `users`, `roles`, dan `permissions`.

---

## 5. Helper Frontend (`resources/js/lib/`)

- **`dashboardAssets.js`**: Loader script eksternal (`loadDashboardScript`) berbasis `Map` agar setiap file JS hanya dimuat sekali.
- **`useAlert.js`**: Wrapper SweetAlert (`/assets/js/sweetalert.js`) untuk dialog `success()`, `error()`, dan `confirm()`.
- **`useUnsavedChanges.js` & `unsavedHistoryGuard.js`**: Mencegah kehilangan perubahan form yang belum disimpan saat modal aktif, baik saat navigasi Inertia, penutupan tab (`beforeunload`), maupun tombol Back/Forward browser (`popstate`).

---

## 6. Halaman Awal

- `resources/js/pages/Dashboard/Index.vue` (`GET /`, route `home`): Halaman dashboard starter dengan ringkasan stack (`Template`, `Frontend`, `Routing SPA`, `Tema`) menggunakan `DashboardLayout`.
- `resources/js/pages/About.vue` (`GET /about`, route `about`): Halaman informasi aplikasi menggunakan `DashboardLayout` (tidak ditampilkan di menu sidebar).
