# Product Requirements Document (PRD) — RancangHub

**Status Dokumen:** Baseline Fitur Eksisting (As-Built PRD)  
**Tanggal:** 30 November 2026  
**Aplikasi:** RancangHub (`Laravel ^13.17` · `PHP ^8.3 / 8.4` · `Inertia.js` · `Vue 3` · `Tailwind CSS v4` · Template `Farol`)

---

## 1. Ringkasan Eksekutif

**RancangHub** adalah aplikasi web internal berbasis SPA (*Server-Driven Single Page Application*) yang berfungsi sebagai workspace terpusat untuk manajemen akses pengguna (*Role-Based Access Control*), manajemen data client (*Client Management*), dan inventarisasi infrastruktur komputasi (*Infrastructure Inventory*).

Dokumen ini mendefinisikan spesifikasi produk dari seluruh fitur yang telah dibangun dan aktif berjalan di dalam repositori saat ini, mencakup:
1. **Autentikasi & Keamanan Sesi**
2. **Dashboard Shell, Navigasi, & Sistem Tema**
3. **Master Data — User Management (`Users`, `Roles`, `Permissions`)**
4. **Master Data — Client Management (`/clients`)**
5. **Infra — Source Management (`Internal` & `External`)**
6. **Infra — Server Management (Unified `Physical` & `Compute Instance`)**

---

## 2. Tujuan Produk & Ruang Lingkup

### 2.1 Tujuan Utama
- Menyediakan sistem otentikasi dan manajemen hak akses terpusat yang aman bagi tim internal.
- Menyediakan fondasi pendataan client perusahaan maupun individu (`Client Management`) sebagai basis untuk layanan *Service Catalog*, *Subscription*, *Billing*, dan *Invoice Management* pada fase berikutnya.
- Menyediakan pencatatan sumber infrastruktur (*Infra Source*), baik internal (`HomeLab`, `Rack Kantor`) maupun eksternal (`VPS Provider`, `Cloud/CDN`).
- Menyediakan inventarisasi server fisik maupun *compute instance* (VM, LXC, Docker, VPS, Shared Hosting) dalam satu struktur hierarkis yang terhubung ke sumbernya serta memantau kapasitas alokasi CPU/RAM/Storage antara host dan child instance.

### 2.2 Ruang Lingkup Saat Ini (*In-Scope*)
- Login, Logout, rate limiting percobaan login, dan terminasi otomatis sesi akun nonaktif.
- Shell dashboard responsif (*light/dark mode*, pencarian menu sidebar, guard perubahan form belum tersimpan).
- CRUD penuh untuk `Users`, `Roles`, dan `Permissions` khusus `superadmin`.
- CRUD penuh untuk `Client` (`/clients`) dengan proteksi permission (`view/create/update/delete clients`), kode otomatis `CLT-<ULID>` yang immutable, status toggle `active`/`inactive`, serta soft delete.
- CRUD penuh untuk `Infra Source` (`/infra/sources`) dan `Infra Server` (`/infra/servers`) untuk pengguna terautentikasi.
- Seeders awal untuk role, permission, user default, client contoh, source contoh, dan server contoh.

### 2.3 Di Luar Ruang Lingkup Saat Ini (*Out-of-Scope*)
Hal berikut belum diimplementasikan pada fase saat ini dan berada pada backlog fase berikutnya:
- *Service Catalog*, *Service Subscription*, *Client Server Assignment*, *Backup Management*, *Maintenance Management*, *Project Management*.
- *Invoice Management*, *Payment Management*, dan *Automated Billing*.
- *Client Portal* dan *Infrastructure Monitoring* *real-time* (CPU usage/uptime/ping agent/API sync).
- Penegakan middleware berbasis permission per aksi pada rute `/infra/*` (saat ini `/infra/*` menggunakan middleware `auth`, sedangkan `/clients` sudah menegakkan `permission:*`).

---

## 3. Persona Pengguna & Matriks Hak Akses

Aplikasi mendefinisikan 3 role utama pada guard `web` (via `spatie/laravel-permission`) dengan total **25 permission**:

| Role | Deskripsi | Hak Akses Rute Aktif | Permission Default (`RoleSeeder`) |
| --- | --- | --- | --- |
| **Superadmin** | Pengelola penuh sistem, akses user, client, dan infrastruktur | Semua rute `auth` + `/clients` + `/users`, `/roles`, `/permissions` (`role:superadmin`) | Seluruh **25 permission** (`view dashboard`, `users`, `roles`, `permissions`, `clients`, `infra sources`, `infra servers`) |
| **Admin** | Pengelola operasional client dan infrastruktur | Semua rute `auth` (`/`, `/about`, `/clients`, `/infra/sources`, `/infra/servers`) | `view dashboard`, `view users`, `view/create/update/delete clients`, `view/create/update/delete infra sources`, `view/create/update/delete infra servers` |
| **User** | Pengguna standar dengan akses baca terhadap workspace | Semua rute `auth` (`/`, `/about`, `/clients` baca saja, `/infra/sources`, `/infra/servers`) | `view dashboard`, `view clients`, `view infra sources`, `view infra servers` |

### Matriks Permission Modul Client Management

| Permission | Superadmin | Admin | User | Endpoint Terkait |
| --- | --- | --- | --- | --- |
| `view clients` | Yes | Yes | Yes | `GET /clients` |
| `create clients` | Yes | Yes | No | `POST /clients` |
| `update clients` | Yes | Yes | No | `PUT /clients/{client}`, `PATCH /clients/{client}/status` |
| `delete clients` | Yes | Yes | No | `DELETE /clients/{client}` |

> **Catatan Implementasi Akses:**  
> - `RoleSeeder` menggunakan `givePermissionTo(...)` agar penambahan permission modul baru tidak menghapus *custom permission* atau konfigurasi role eksisting.  
> - Pada `routes/web.php`, seluruh endpoint `/clients` dilindungi middleware `auth` serta `permission:*` (`view/create/update/delete clients`), dan setiap `FormRequest` Client juga memverifikasi `authorize()`. User tanpa permission menerima respons `403 Forbidden`.  
> - Rute `/users`, `/roles`, `/permissions` dibatasi `middleware('role:superadmin')`, sedangkan `/infra/sources` dan `/infra/servers` berada di `middleware('auth')`.

---

## 4. Kebutuhan Fungsional per Modul

### 4.1 Modul Autentikasi & Proteksi Sesi

**Rute:** `GET /login`, `POST /login`, `POST /logout`  
**Komponen Utama:** `AuthenticatedSessionController`, `LoginRequest`, `EnsureUserIsActive`, `Auth/Login.vue`

#### Fitur & Aturan Bisnis
1. **Login Kredensial & Status Aktif:**
   - Input: `email` (wajib, format email, maks 255 karakter), `password` (wajib), `remember` (opsional, boolean).
   - Hanya akun dengan `is_active = true` dan tidak dalam status soft-deleted yang dapat masuk.
2. **Rate Limiting:**
   - Maksimal **5 percobaan gagal** per kombinasi `email` (lowercase) + IP address.
   - Percobaan ke-6 diblokir sementara selama ~60 detik dengan pesan tunggu dalam detik.
3. **Proteksi Sesi Berjalan (`EnsureUserIsActive`):**
   - Middleware global `web` memeriksa status `is_active` pada setiap request terautentikasi.
   - Jika akun dinonaktifkan saat sesi masih aktif, sistem otomatis melakukan logout, invalidasi session, regenerasi CSRF token, dan mengarahkan kembali ke `/login` dengan error key `account`.
4. **Dukungan Reverse Proxy & Redirect Cerdas:**
   - `trustProxies(at: '*')` mempertahankan skema `https://` (`X-Forwarded-Proto`) dan host.
   - Guest yang mengakses rute terproteksi diarahkan ke `/login` dengan `url.intended`; user login yang membuka `/login` diarahkan ke `/`.

#### Kriteria Penerimaan
- Guest yang mengakses `/`, `/clients`, `/infra/sources`, `/infra/servers`, atau `/users` diarahkan ke `/login`.
- Login dengan akun nonaktif atau terhapus ditolak tanpa menyimpan password di flash input.
- Perubahan `is_active` menjadi `false` langsung memutus sesi user pada request berikutnya.

---

### 4.2 Modul Dashboard Shell, Navigasi, & UX

**Rute:** `GET /` (`home`), `GET /about` (`about`)  
**Komponen Utama:** `DashboardLayout.vue`, `DashboardSidebar.vue`, `DashboardNavbar.vue`, `DashboardFooter.vue`, `HandleInertiaRequests`

#### Struktur Navigasi (`DashboardSidebar.vue`)
```text
Dashboard

MASTER DATA
├── User Management        (tampil jika superadmin)
│   ├── Users
│   ├── Role
│   └── Permission
└── Client                 (tampil jika user memiliki permission `view clients`)

INFRA
├── Source
└── Server
```
- Section **MASTER DATA** tetap tampil apabila pengguna memiliki akses `Client` (`auth.canViewClients`) meskipun tidak memiliki akses `User Management` (`auth.canManageMasterData`).

#### Utilitas Header, Tema, & Pengaman UX
- Toggle collapse/expand sidebar di desktop dan drawer responsif di layar `< 1200px`.
- Pencarian menu sidebar cepat (`searchMenu()` mencakup `Dashboard`, `Client`, `User Management`, `Source`, `Server`).
- Toggle **Light / Dark Mode** yang tersimpan di `localStorage` (`farol_theme`) dengan anti-flicker script di `app.blade.php`.
- Tampilan jam & tanggal lokal (`id-ID`), dropdown profil (`Log Out`), konfirmasi SweetAlert (`useAlert.js`), serta guard perubahan form belum disimpan (`useUnsavedChanges.js` + `unsavedHistoryGuard.js`).

---

### 4.3 Modul Master Data — User Management

**Rute (`middleware: ['auth', 'role:superadmin']`):**
- `GET/POST/PUT/DELETE /users`, `PATCH /users/{user}/status`
- `GET/POST/PUT/DELETE /roles`
- `GET/POST/PUT/DELETE /permissions`

#### Fitur & Aturan Bisnis
1. **Users (`Users/Index.vue`, `UserController`, `UserService`):**
   - Daftar user terpaginasi (`10` per halaman) dengan pencarian debounced (`350ms`) pada nama/email serta filter `role` dan `status`.
   - Setiap user memiliki tepat **1 role** (`syncRoles([$role])`).
   - Melarang pengguna mengubah role, menonaktifkan, atau menghapus akunnya sendiri, serta melarang penghapusan akun `superadmin` (`403 Forbidden`). Penghapusan menonaktifkan `is_active = false` + `SoftDeletes` dalam transaksi DB.
2. **Roles (`Roles/Index.vue`, `RoleController`, `RoleService`):**
   - Daftar role guard `web` dengan `permissions_count` & `users_count`.
   - Modal Create/Edit/View dengan pencarian permission, `Pilih Semua`, dan pengelompokan kategori (`Umum`, `User Management`, `Client`, `Infra`, `Lainnya`). Role `superadmin` tidak dapat dihapus.
3. **Permissions (`Permissions/Index.vue`, `PermissionController`, `PermissionService`):**
   - CRUD permission pada guard `web` dengan nama unik maks 125 karakter.

---

### 4.4 Modul Master Data — Client Management

**Rute:**
- `GET /clients` (`clients.index`, `permission:view clients`)
- `POST /clients` (`clients.store`, `permission:create clients`)
- `PUT /clients/{client}` (`clients.update`, `permission:update clients`)
- `PATCH /clients/{client}/status` (`clients.status`, `permission:update clients`)
- `DELETE /clients/{client}` (`clients.destroy`, `permission:delete clients`)

**Komponen Utama:** `ClientController`, `ClientService`, `ClientRepository`, `Client`, `StoreClientRequest`, `UpdateClientRequest`, `UpdateClientStatusRequest`, `resources/js/pages/Clients/Index.vue`

#### Fitur & Aturan Bisnis
1. **Client List (`FR-01`):**
   - Menampilkan kolom: `No`, `Client Name`, `Client Code`, `Type`, `PIC`, `Phone`, `Email`, `Status`, `Action`.
   - Server-side pagination (`10` item/halaman), urut data terbaru (`orderByDesc('id')`), pencarian debounced `350ms` pada `code`, `name`, `pic_name`, `phone`, `email`, dan `billing_email`.
   - Filter server-side `type` (`individual` / `company`) dan `status` (`active` / `inactive`); filter dan search dipertahankan saat berpindah halaman dengan Inertia partial reload (`only: ['clients', 'filters']`).
   - Empty state tampil ketika tidak ada data yang sesuai.
2. **Create & Update Client (`FR-02`, `FR-04`):**
   - Modal terbagi menjadi 3 bagian: **General Information** (`name`, `type`, `status`), **Contact Information** (`pic_name`, `phone`, `email`, `address`), dan **Billing Information** (`billing_email`, `tax_number`, `notes`).
   - `code` dihasilkan otomatis dengan prefix `CLT-<ULID>` menggunakan `GeneratesInventoryCode` + guard pada `Client::save()`, bersifat **unique**, **immutable** setelah dibuat (diabaikan pada form/request maupun dipulihkan pada model `save()`), dan tetap tersimpan pada record yang di-soft-delete.
   - `name` dan `email` tidak wajib unik; `phone` dan `tax_number` disimpan sebagai string tanpa pemaksaan format spesifik; seluruh string di-trim sebelum validasi & penyimpanan.
   - `billing_email` bersifat opsional (fallback ke `email` utama ditampilkan pada detail & siap digunakan modul billing fase berikutnya).
3. **View Client (`FR-03`):**
   - Modal detail menampilkan informasi terstruktur (`General Information`, `Contact Information`, `Billing Information`, `Additional Information`, `Created At`, `Last Updated`) tanpa tab placeholder untuk modul masa depan.
4. **Update Status & Soft Delete (`FR-05`, `FR-06`):**
   - Toggle status inline (`Active ↔ Inactive`) dengan konfirmasi SweetAlert (hanya interaktif bagi user dengan permission `update clients`).
   - Hapus menggunakan `SoftDeletes` dengan dialog konfirmasi, mempertahankan `code` dan histori di database, serta menyembunyikan data terhapus dari endpoint normal (`404` pada route binding).
   - Tombol Create, Edit, dan Delete pada UI disembunyikan jika user tidak memiliki permission terkait, sementara backend tetap menegakkan HTTP `403`.

#### Kriteria Penerimaan
- Menu **Client** tampil di section **MASTER DATA** berdasarkan permission `view clients` (tanpa mensyaratkan `superadmin`).
- CRUD Client, validasi field, prefix kode `CLT-`, imutabilitas kode, search/filter/pagination, status toggle, dan soft delete berjalan sesuai aturan.
- Pengguna tanpa permission menerima `403 Forbidden` pada seluruh endpoint terkait.

---

### 4.5 Modul Infra — Source Management

**Rute (`middleware: 'auth'`):** `GET /infra/sources`, `POST /infra/sources`, `PUT /infra/sources/{infraSource}`, `PATCH /infra/sources/{infraSource}/status`, `DELETE /infra/sources/{infraSource}`  
**Komponen Utama:** `InfraSourceController`, `InfraSourceService`, `InfraSourceRepository`, `Infra/Sources/Index.vue`

#### Fitur & Aturan Bisnis
- Mengelola `infra_sources`: `name` (unik, maks 150), `type` (`internal` / `external`), `website` (URL opsional), `status` (`active` / `inactive`), `notes`.
- Paginasi `10`/halaman, pencarian (`name`, `website`, `notes`), filter (`type`, `status`), inline status toggle, dan proteksi hapus apabila masih digunakan oleh `InfraServer` (`DELETE_BLOCKED_BY_SERVERS`).

---

### 4.6 Modul Infra — Server Management (Unified Physical & Compute Instance)

**Rute (`middleware: 'auth'`):** `GET /infra/servers`, `POST /infra/servers`, `PUT /infra/servers/{infraServer}`, `PATCH /infra/servers/{infraServer}/status`, `DELETE /infra/servers/{infraServer}`  
**Komponen Utama:** `InfraServerController`, `InfraServerService`, `InfraServerRepository`, `InfraServer`, `GeneratesInventoryCode`, `Infra/Servers/Index.vue`

#### Fitur & Aturan Bisnis
- Menyatukan host fisik & compute instance pada satu tabel `infra_servers` dengan kode otomatis `SRV-<ULID>`.
- **6 Tipe:** `physical`, `vm`, `lxc`, `docker`, `vps`, `shared_hosting`. **4 Status:** `planned`, `active`, `inactive`, `retired`.
- Relasi ke `infra_sources` (`restrictOnDelete`) dan *self-referencing* `parent_id` (`restrictOnDelete`) dengan proteksi anti-circular parent (`UpdateInfraServerRequest` + `lockForUpdate()` di `InfraServer::save()`).
- Spesifikasi kapasitas (`cpu_model`, `cpu_cores`, `ram_mb` dengan input/tampilan `ram_gb`, `storage_gb`) dan perhitungan ringkasan alokasi child beserta penanda overcommit (`allocationSummary()`).
- Proteksi hapus jika server masih memiliki child (`DELETE_BLOCKED_BY_CHILDREN`).

---

## 5. Arsitektur Sistem & Model Data

### 5.1 Pola Arsitektur Backend
Seluruh modul bisnis mengikuti pemisahan tanggung jawab berlapis yang didaftarkan melalui `RepositoryServiceProvider` dan `ServiceServiceProvider`:

```text
HTTP Request → FormRequest (Validasi & Otorisasi) → Controller → ServiceInterface (Logika Bisnis) → RepositoryInterface (Query Eloquent) → Model / Database
```

### 5.2 Skema Database (`clients`)
Migrasi: `database/migrations/2026_11_30_012854_create_clients_table.php`

| Kolom | Tipe | Constraint & Index |
| --- | --- | --- |
| `id` | `bigint` | Primary Key |
| `code` | `varchar(50)` | Unique, required (`CLT-<ULID>`) |
| `name` | `varchar(150)` | Required |
| `type` | `varchar(20)` | Indexed (`individual`, `company`) |
| `pic_name` | `varchar(150)` | Nullable |
| `phone` | `varchar(30)` | Nullable |
| `email` | `varchar(255)` | Nullable |
| `billing_email` | `varchar(255)` | Nullable |
| `address` | `text` | Nullable |
| `tax_number` | `varchar(50)` | Nullable |
| `status` | `varchar(20)` | Indexed, default `active` (`active`, `inactive`) |
| `notes` | `text` | Nullable |
| `created_at` | `timestamp` | Nullable |
| `updated_at` | `timestamp` | Nullable |
| `deleted_at` | `timestamp` | Nullable (`SoftDeletes`) |

### 5.3 Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        boolean is_active
        timestamp deleted_at
    }
    ROLES {
        bigint id PK
        string name
        string guard_name
    }
    PERMISSIONS {
        bigint id PK
        string name
        string guard_name
    }
    CLIENTS {
        bigint id PK
        string code UK
        string name
        string type
        string pic_name
        string phone
        string email
        string billing_email
        text address
        string tax_number
        string status
        text notes
        timestamp deleted_at
    }
    INFRA_SOURCES {
        bigint id PK
        string name UK
        string type
        string website
        string status
        text notes
    }
    INFRA_SERVERS {
        bigint id PK
        string code UK
        string name
        string type
        bigint infra_source_id FK
        bigint parent_id FK
        string hostname
        string ip_address
        string management_ip
        string operating_system
        string cpu_model
        decimal cpu_cores
        bigint ram_mb
        decimal storage_gb
        string status
    }

    USERS }o--o{ ROLES : "assigned via model_has_roles"
    ROLES }o--o{ PERMISSIONS : "granted via role_has_permissions"
    INFRA_SOURCES ||--o{ INFRA_SERVERS : "provides"
    INFRA_SERVERS ||--o{ INFRA_SERVERS : "hosts child instances"
```

### 5.4 Data Awal (Seeders)
Saat menjalankan `DatabaseSeeder`:
- **Selalu dijalankan:** `RoleSeeder` (3 role, 25 permission) dan `UserSeeder` (`superadmin@rancanghub.test`, `admin@rancanghub.test`, `user@rancanghub.test`, password default `password`).
- **Environment `local` / `testing` saja:**
  - `DummyUserSeeder` (`superadmin@example.com`, `admin@example.com`, `user@example.com`)
  - `ClientSeeder` (idempoten via `withTrashed()->firstOrCreate`; berisi 5 data client: korporat aktif dengan billing email berbeda, korporat aktif dengan billing email sama, individu aktif, korporat nonaktif, dan individu aktif dengan data kontak minimal)
  - `InfraSourceSeeder` (`HomeLab Proxmox`, `Server Rack Kantor`, `Cloudflare`, `Contabo VPS`)
  - `InfraServerSeeder` (`HomeServer Proxmox Node 01`, `VM App Internal`, `VPS Production Gateway`)

---

## 6. Kebutuhan Non-Fungsional & Jaminan Kualitas

| Kategori | Implementasi Saat Ini |
| --- | --- |
| **Keamanan** | Session auth Laravel, CSRF protection, rate limiting login (5x/IP+email), middleware `EnsureUserIsActive`, pembatasan rute `role:superadmin` & `permission:*`, otorisasi `FormRequest`, validasi IP/email/URL, proteksi penghapusan relasional. |
| **Konsistensi Data** | Transaksi DB untuk soft-delete user, pemeriksaan anti-circular `parent_id` dengan `lockForUpdate()`, dan imutabilitas kode `CLT-<ULID>` pada model `Client`. |
| **Performa & UI** | Paginasi server-side (10/halaman) dengan query string, pencarian debounced 350ms, partial reload Inertia (`only`), loading indicator & proteksi duplicate submit (`form.processing`), tema Dark/Light tanpa flicker, dukungan mobile drawer. |
| **Standar Kode & Uji Otomatis** | Pemformatan PHP menggunakan Laravel Pint (`vendor/bin/pint`), serta suite PHPUnit (`php artisan test --compact`) mencakup **51 test cases / 609 assertions** di `AuthenticationTest`, `ClientCrudTest`, `UserCrudTest`, `RoleCrudTest`, `PermissionCrudTest`, `InfraSourceCrudTest`, `InfraServerCrudTest`, `InertiaPagesTest`, dan `ExampleTest`. |
| **Deployment** | Dukungan container via `Dockerfile`, `docker-compose.yml`, konfigurasi Nginx/PHP-FPM, dan script `deploy.sh` (lihat `docs/docker-deployment.md`). |
