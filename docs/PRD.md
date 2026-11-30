# Product Requirements Document (PRD) — RancangHub

**Status Dokumen:** Baseline Fitur Eksisting (As-Built PRD)  
**Tanggal:** 30 November 2026  
**Aplikasi:** RancangHub (`Laravel ^13.17` · `PHP ^8.3 / 8.4` · `Inertia.js` · `Vue 3` · `Tailwind CSS v4` · Template `Farol`)

---

## 1. Ringkasan Eksekutif

**RancangHub** adalah aplikasi web internal berbasis SPA (*Server-Driven Single Page Application*) yang berfungsi sebagai workspace terpusat untuk manajemen akses pengguna (*Role-Based Access Control*), manajemen data client (*Client Management*), inventarisasi infrastruktur komputasi (*Infrastructure Inventory*), serta katalog layanan (*Service Catalog*).

Dokumen ini mendefinisikan spesifikasi produk dari seluruh fitur yang telah dibangun dan aktif berjalan di dalam repositori saat ini, mencakup:
1. **Autentikasi & Keamanan Sesi**
2. **Dashboard Shell, Navigasi, & Sistem Tema**
3. **Master Data — User Management (`Users`, `Roles`, `Permissions`)**
4. **Master Data — Client Management (`/clients`)**
5. **Infra — Source Management (`Internal` & `External`)**
6. **Infra — Server Management (Unified `Physical` & `Compute Instance`)**
7. **Service Management — Service Category & Service Catalog (`/services/catalogs`)**

---

## 2. Tujuan Produk & Ruang Lingkup

### 2.1 Tujuan Utama
- Menyediakan sistem otentikasi dan manajemen hak akses terpusat yang aman bagi tim internal.
- Menyediakan fondasi pendataan client perusahaan maupun individu (`Client Management`) dan master katalog layanan beserta kategori dinamisnya (`Service Catalog`) sebagai basis untuk *Service Subscription*, *Billing*, dan *Invoice Management* pada fase berikutnya.
- Menyediakan pencatatan sumber infrastruktur (*Infra Source*), baik internal (`HomeLab`, `Rack Kantor`) maupun eksternal (`VPS Provider`, `Cloud/CDN`).
- Menyediakan inventarisasi server fisik maupun *compute instance* (VM, LXC, Docker, VPS, Shared Hosting) dalam satu struktur hierarkis yang terhubung ke sumbernya serta memantau kapasitas alokasi CPU/RAM/Storage antara host dan child instance.

### 2.2 Ruang Lingkup Saat Ini (*In-Scope*)
- Login, Logout, rate limiting percobaan login, dan terminasi otomatis sesi akun nonaktif.
- Shell dashboard responsif (*light/dark mode*, pencarian menu sidebar, guard perubahan form belum tersimpan).
- CRUD penuh untuk `Users`, `Roles`, dan `Permissions` khusus `superadmin`.
- CRUD penuh untuk `Client` (`/clients`) dengan proteksi permission (`view/create/update/delete clients`), kode otomatis `CLT-<ULID>` yang immutable, status toggle `active`/`inactive`, serta soft delete.
- CRUD penuh untuk `Infra Source` (`/infra/sources`) dan `Infra Server` (`/infra/servers`) untuk pengguna terautentikasi.
- CRUD penuh untuk `Service Category` (`/services/categories`, diakses via modal di halaman Service Catalog) dan `Service Catalog` (`/services/catalogs`) dengan proteksi permission granular, kode otomatis `SVC-<ULID>` yang immutable, validasi `billing_type`/`billing_cycle`, serta nominal `default_price` berbasis `decimal(18,2)`.
- Seeders untuk role, permission, user default, kategori layanan standar, serta data contoh untuk client, source, server, dan katalog layanan.

### 2.3 Di Luar Ruang Lingkup Saat Ini (*Out-of-Scope*)
Fitur berikut **belum diimplementasikan** pada fase ini:
- *Client Service Subscription*, *Server Assignment*, *Backup Configuration & Monitoring*, *Maintenance Contract & Log*, dan *Project Management*.
- *Invoice Generation*, *Payment Management*, *Automated Billing*, *Usage-based Billing*, *Resource Metering*, *Discount Management*, dan *Tax Calculation*.
- *Client Portal* dan *Infrastructure Monitoring* *real-time* (CPU usage/uptime/ping agent/API sync).
- Penegakan middleware berbasis permission per aksi pada rute `/infra/*` (saat ini `/infra/*` menggunakan middleware `auth`, sedangkan `/clients` dan `/services/*` sudah menegakkan `permission:*`).

---

## 3. Persona Pengguna & Matriks Hak Akses

Aplikasi mendefinisikan 3 role utama pada guard `web` (via `spatie/laravel-permission`) dengan total **33 permission**:

| Role | Deskripsi | Hak Akses Rute Aktif | Permission Default (`RoleSeeder`) |
| --- | --- | --- | --- |
| **Superadmin** | Pengelola penuh sistem, akses user, client, layanan, dan infrastruktur | Semua rute `auth` + `/clients` + `/services/*` + `/users`, `/roles`, `/permissions` (`role:superadmin`) | Seluruh **33 permission** (`view dashboard`, `users`, `roles`, `permissions`, `clients`, `service categories`, `service catalogs`, `infra sources`, `infra servers`) |
| **Admin** | Pengelola operasional client, layanan, dan infrastruktur | Semua rute `auth` (`/`, `/about`, `/clients`, `/services/*`, `/infra/sources`, `/infra/servers`) | `view dashboard`, `view users`, `view/create/update/delete` untuk `clients`, `service categories`, `service catalogs`, `infra sources`, `infra servers` |
| **User** | Pengguna standar dengan akses baca terhadap workspace | Semua rute `auth` (`/`, `/about`, `/clients` baca saja, `/services/*` baca saja, `/infra/sources`, `/infra/servers`) | `view dashboard`, `view clients`, `view service categories`, `view service catalogs`, `view infra sources`, `view infra servers` |

### Matriks Permission Modul Client & Service Management

| Permission | Superadmin | Admin | User | Endpoint Terkait |
| --- | --- | --- | --- | --- |
| `view clients` | Yes | Yes | Yes | `GET /clients` |
| `create clients` | Yes | Yes | No | `POST /clients` |
| `update clients` | Yes | Yes | No | `PUT /clients/{client}`, `PATCH /clients/{client}/status` |
| `delete clients` | Yes | Yes | No | `DELETE /clients/{client}` |
| `view service categories` | Yes | Yes | Yes | `GET /services/categories` |
| `create service categories` | Yes | Yes | No | `POST /services/categories` |
| `update service categories` | Yes | Yes | No | `PUT /services/categories/{serviceCategory}`, `PATCH /services/categories/{serviceCategory}/status` |
| `delete service categories` | Yes | Yes | No | `DELETE /services/categories/{serviceCategory}` |
| `view service catalogs` | Yes | Yes | Yes | `GET /services/catalogs` |
| `create service catalogs` | Yes | Yes | No | `POST /services/catalogs` |
| `update service catalogs` | Yes | Yes | No | `PUT /services/catalogs/{serviceCatalog}`, `PATCH /services/catalogs/{serviceCatalog}/status` |
| `delete service catalogs` | Yes | Yes | No | `DELETE /services/catalogs/{serviceCatalog}` |

> **Catatan Implementasi Akses:**  
> - `RoleSeeder` menggunakan `givePermissionTo(...)` agar penambahan permission modul baru tidak menghapus *custom permission* atau konfigurasi role eksisting.  
> - Seluruh endpoint `/clients`, `/services/categories`, dan `/services/catalogs` dilindungi middleware `auth` serta `permission:*`, ditambah pengecekan `authorize()` pada setiap `FormRequest`. User tanpa permission menerima HTTP `403 Forbidden`.

---

## 4. Kebutuhan Fungsional per Modul

### 4.1 Modul Autentikasi & Proteksi Sesi

**Rute:** `GET /login`, `POST /login`, `POST /logout`  
**Komponen Utama:** `AuthenticatedSessionController`, `LoginRequest`, `EnsureUserIsActive`, `Auth/Login.vue`

- Input `email` (wajib, maks 255), `password` (wajib), `remember` (opsional). Hanya user dengan `is_active = true` dan tidak soft-deleted yang dapat masuk.
- Rate limiting maksimal **5 percobaan gagal** per `email` (lowercase) + IP (blokir ~60 detik).
- Middleware `EnsureUserIsActive` otomatis memutus sesi apabila user dinonaktifkan saat masih login.
- `trustProxies(at: '*')` mempertahankan skema HTTPS saat di belakang reverse proxy.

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

SERVICE MANAGEMENT
└── Service Catalog        (tampil jika user memiliki permission `view service catalogs`)
```
- Section **MASTER DATA** tetap tampil apabila pengguna memiliki akses `Client` meskipun tidak memiliki akses `User Management`.
- Section **SERVICE MANAGEMENT** tampil berdasarkan permission `view service catalogs`. Menu **Subscription**, **Backup**, **Maintenance**, atau **Invoice** tidak ditampilkan sebelum modulnya diimplementasikan.
- Pencarian menu sidebar (`searchMenu()`), toggle sidebar responsif, **Light / Dark Mode** (`localStorage.farol_theme`), SweetAlert (`useAlert.js`), serta `useUnsavedChanges.js`.

---

### 4.3 Modul Master Data — User Management

**Rute (`middleware: ['auth', 'role:superadmin']`):** `/users`, `/roles`, `/permissions`  
- **Users:** Paginasi `10`/halaman, search debounced `350ms`, filter `role` & `status`, single role per user, proteksi hapus/ubah role/nonaktifkan diri sendiri serta proteksi akun `superadmin`, soft delete dalam transaksi DB.
- **Roles:** Daftar role guard `web` dengan pengelompokan permission (`Umum`, `User Management`, `Client`, `Service Management`, `Infra`, `Lainnya`). Role `superadmin` tidak dapat dihapus.
- **Permissions:** CRUD permission guard `web`.

---

### 4.4 Modul Master Data — Client Management

**Rute:** `/clients` (`view/create/update/delete clients`)  
**Komponen Utama:** `ClientController`, `ClientService`, `ClientRepository`, `Client`, `resources/js/pages/Clients/Index.vue`

- **List (`FR-01`):** Kolom `No`, `Client Name`, `Client Code`, `Type`, `PIC`, `Phone`, `Email`, `Status`, `Action`; server-side pagination (`10`/halaman), search debounced `350ms` (`code`, `name`, `pic_name`, `phone`, `email`, `billing_email`), filter `type` (`individual`/`company`) & `status` (`active`/`inactive`), partial reload Inertia.
- **Create, View, Update (`FR-02`–`FR-04`):** Form 3 bagian (**General Information**, **Contact Information**, **Billing Information**). `code` dibuat otomatis (`CLT-<ULID>`), unique, dan immutable. `billing_email` opsional (fallback ke `email` utama ditampilkan pada detail).
- **Status & Soft Delete (`FR-05`–`FR-06`):** Inline toggle `Active ↔ Inactive` dengan konfirmasi SweetAlert, serta soft delete (`SoftDeletes`) yang mempertahankan `code` dan histori di database.

---

### 4.5 Modul Infra — Source Management

**Rute (`middleware: 'auth'`):** `/infra/sources`  
- Pendataan sumber infrastruktur (`internal` / `external`), `website`, `status`, dan `notes` dengan proteksi hapus apabila masih direferensikan oleh server (`DELETE_BLOCKED_BY_SERVERS`).

---

### 4.6 Modul Infra — Server Management (Unified Physical & Compute Instance)

**Rute (`middleware: 'auth'`):** `/infra/servers`  
- Penyatuan mesin fisik (`physical`) & compute instance (`vm`, `lxc`, `docker`, `vps`, `shared_hosting`) dengan kode `SRV-<ULID>`, relasi ke `infra_sources` & *self-referencing* `parent_id` anti-circular, spesifikasi (`cpu_model`, `cpu_cores`, `ram_mb` / input `ram_gb`, `storage_gb`), deteksi overcommit child (`allocationSummary()`), dan proteksi hapus bila memiliki child (`DELETE_BLOCKED_BY_CHILDREN`).

---

### 4.7 Modul Service Management — Service Catalog & Category Management

**Rute Categories (`permission:* service categories`):**
- `GET /services/categories` (`services.categories.index`, JSON response untuk modal)
- `POST /services/categories` (`services.categories.store`)
- `PUT /services/categories/{serviceCategory}` (`services.categories.update`)
- `PATCH /services/categories/{serviceCategory}/status` (`services.categories.status`)
- `DELETE /services/categories/{serviceCategory}` (`services.categories.destroy`)

**Rute Catalogs (`permission:* service catalogs`):**
- `GET /services/catalogs` (`services.catalogs.index`)
- `POST /services/catalogs` (`services.catalogs.store`)
- `PUT /services/catalogs/{serviceCatalog}` (`services.catalogs.update`)
- `PATCH /services/catalogs/{serviceCatalog}/status` (`services.catalogs.status`)
- `DELETE /services/catalogs/{serviceCatalog}` (`services.catalogs.destroy`)

**Komponen Utama:** `ServiceCategoryController`, `ServiceCatalogController`, `ServiceCategoryService`, `ServiceCatalogService`, `ServiceCategoryRepository`, `ServiceCatalogRepository`, `resources/js/pages/Services/Catalogs/Index.vue`, `CategoryManagementModal.vue`, `ServiceCatalogForm.vue`

#### Aturan Bisnis & Fitur
1. **Category Management (`FR-01`):**
   - Diakses lewat tombol **Manage Categories** di halaman Service Catalog melalui modal (`CategoryManagementModal.vue`), tanpa menu sidebar terpisah.
   - Kategori dinamis (bukan enum) dengan nama unik (maks 100 karakter), deskripsi opsional, dan status `active`/`inactive`.
   - Kategori yang masih direferensikan oleh Service Catalog **tidak dapat dihapus**, termasuk apabila katalog terkait sudah di-soft-delete (`withTrashed()->exists()` + FK `restrictOnDelete`).
   - Kategori `inactive` tidak dapat dipilih untuk katalog baru atau saat memindahkan kategori katalog lain, tetapi katalog eksisting yang sudah memakai kategori tersebut tetap dapat diedit tanpa dipaksa mengganti kategori.
2. **Service Catalog List (`FR-02`):**
   - Kolom: `No`, `Service Name`, `Service Code`, `Category`, `Billing Type`, `Billing Cycle`, `Billing Unit`, `Default Price`, `Status`, `Action`.
   - Server-side pagination (`10`/halaman), urut terbaru (`orderByDesc('id')`), search debounced `350ms` (`code`, `name`, `description`, `category.name`), filter `category`, `billing_type`, `billing_cycle`, dan `status`, dengan Inertia partial reload (`only: ['catalogs', 'categories', 'filters', 'options']`).
3. **Billing Type, Cycle, Unit, & Default Price (`Section 5` & `FR-03`–`FR-05`):**
   - **Billing Type:** `recurring` (*Recurring*) dan `one_time` (*One Time*).
   - **Billing Cycle:** `monthly` (*Monthly*), `quarterly` (*Quarterly*), `semi_annually` (*Every 6 Months*), `yearly` (*Yearly*). Wajib diisi untuk `recurring`, wajib `null` untuk `one_time` (disembunyikan dan dikosongkan otomatis di form ketika memilih `One Time`, serta ditolak oleh `prohibitedIf` bila dikirim non-null ke backend).
   - **Billing Unit:** String bebas (maks 50 karakter) dengan 13 pilihan awal (`Server`, `Instance`, `Database`, `Application`, `Package`, `GB`, `TB`, `Domain`, `Certificate`, `Hour`, `Project`, `License`, `Service`).
   - **Default Price & Currency:** Disimpan sebagai `decimal(18,2)` (`string` tanpa operasi floating-point). Mendukung harga referensi >= 0 (`max 16 digit integer + 2 desimal`), `0.00` (**Free**), maupun `null` (**Custom Pricing**). Currency default `IDR` (`IDR`, `USD`, `SGD`, `EUR`, 3 huruf kapital). Form input mendukung pemformatan ribuan otomatis di frontend tanpa mengubah nilai numerik bersih ke backend.
   - **Service Code:** Otomatis dibuat dengan prefix `SVC-<ULID>`, unique, dan immutable.
4. **View, Status Toggle, & Soft Delete (`FR-04`, `FR-06`, `FR-07`):**
   - Modal View menampilkan *General Information*, *Billing Configuration* (ringkasan format harga misalnya `Rp500.000 / Instance` · `Billed Monthly`, `Free`, atau `Custom Pricing`), *Additional Information*, `Created At`, dan `Last Updated`.
   - Toggle status inline `Active ↔ Inactive` dengan konfirmasi SweetAlert (membutuhkan `update service catalogs`).
   - Penghapusan menggunakan `SoftDeletes`, mempertahankan `code` dan histori di DB, serta memblokir akses lewat endpoint normal (`404`).

---

## 5. Arsitektur Sistem & Model Data

### 5.1 Pola Arsitektur Backend
```text
HTTP Request → FormRequest (Validasi & Otorisasi) → Controller → ServiceInterface (Logika Bisnis) → RepositoryInterface (Query Eloquent) → Model / Database
```

### 5.2 Skema Database Baru (Phase 1 & Phase 2)

#### `clients` (`database/migrations/2026_11_30_012854_create_clients_table.php`)
- `id`, `code` (`varchar(50)` unique), `name` (`varchar(150)`), `type` (`varchar(20)` indexed), `pic_name` (`varchar(150)` nullable), `phone` (`varchar(30)` nullable), `email` (`varchar(255)` nullable), `billing_email` (`varchar(255)` nullable), `address` (`text` nullable), `tax_number` (`varchar(50)` nullable), `status` (`varchar(20)` default `active` indexed), `notes` (`text` nullable), `timestamps`, `softDeletes`.

#### `service_categories` (`database/migrations/2026_11_30_015150_create_service_categories_table.php`)
- `id`, `name` (`varchar(100)` unique), `description` (`text` nullable), `status` (`varchar(20)` default `active` indexed), `timestamps`.

#### `service_catalogs` (`database/migrations/2026_11_30_015151_create_service_catalogs_table.php`)
- `id`, `code` (`varchar(50)` unique), `service_category_id` (FK `service_categories.id`, `restrictOnDelete`), `name` (`varchar(150)` indexed), `description` (`text` nullable), `billing_type` (`varchar(20)` indexed), `billing_cycle` (`varchar(20)` nullable indexed), `billing_unit` (`varchar(50)`), `default_price` (`decimal(18,2)` nullable), `currency` (`char(3)` default `IDR`), `status` (`varchar(20)` default `active` indexed), `notes` (`text` nullable), `timestamps`, `softDeletes`.

### 5.3 Diagram Relasi Entitas (ERD Terimplementasi)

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
        string email
        string billing_email
        string status
        timestamp deleted_at
    }
    INFRA_SOURCES {
        bigint id PK
        string name UK
        string type
        string website
        string status
    }
    INFRA_SERVERS {
        bigint id PK
        string code UK
        string name
        string type
        bigint infra_source_id FK
        bigint parent_id FK
        decimal cpu_cores
        bigint ram_mb
        decimal storage_gb
        string status
    }
    SERVICE_CATEGORIES {
        bigint id PK
        string name UK
        text description
        string status
    }
    SERVICE_CATALOGS {
        bigint id PK
        string code UK
        bigint service_category_id FK
        string name
        string billing_type
        string billing_cycle
        string billing_unit
        decimal default_price
        char currency
        string status
        timestamp deleted_at
    }

    USERS }o--o{ ROLES : "assigned via model_has_roles"
    ROLES }o--o{ PERMISSIONS : "granted via role_has_permissions"
    INFRA_SOURCES ||--o{ INFRA_SERVERS : "provides"
    INFRA_SERVERS ||--o{ INFRA_SERVERS : "hosts child instances"
    SERVICE_CATEGORIES ||--o{ SERVICE_CATALOGS : "contains"
```

> **Referensi Desain Phase 3 (Belum Diimplementasikan):**  
> Pada Phase 3 direncanakan entitas `SERVICE_SUBSCRIPTIONS` (`CLIENTS ||--o{ SERVICE_SUBSCRIPTIONS`, `SERVICE_CATALOGS ||--o{ SERVICE_SUBSCRIPTIONS`) dan `SUBSCRIPTION_SERVERS` (`SERVICE_SUBSCRIPTIONS ||--o{ SUBSCRIPTION_SERVERS`, `INFRA_SERVERS ||--o{ SUBSCRIPTION_SERVERS`). Belum ada migration maupun model untuk tabel tersebut pada fase ini.

### 5.4 Data Awal (Seeders)
Saat menjalankan `DatabaseSeeder`:
- **Selalu dijalankan (termasuk production):**
  - `RoleSeeder` (3 role, 33 permission)
  - `UserSeeder` (`superadmin@rancanghub.test`, `admin@rancanghub.test`, `user@rancanghub.test`)
  - `ServiceCategorySeeder` (7 kategori awal: `Infrastructure`, `Backup`, `Maintenance`, `Domain & SSL`, `Technical Support`, `Development`, `Other`, idempoten tanpa menimpa perubahan kategori eksisting)
- **Environment `local` / `testing` saja:**
  - `DummyUserSeeder` (`superadmin@example.com`, `admin@example.com`, `user@example.com`)
  - `ClientSeeder` (5 data contoh client idempoten via `withTrashed()->firstOrCreate`)
  - `InfraSourceSeeder` (4 source contoh)
  - `InfraServerSeeder` (3 server contoh)
  - `ServiceCatalogSeeder` (19 contoh layanan mencakup `Recurring` termasuk 6 paket tier VPS IDR & `Dedicated Server Custom`, `One Time`, serta contoh `Free` (`0.00`) dan `Custom Pricing` (`null`))

---

## 6. Kebutuhan Non-Fungsional, Jaminan Kualitas, & Kriteria Penerimaan

| Kategori | Implementasi Terverifikasi |
| --- | --- |
| **Keamanan** | Session auth Laravel, CSRF protection, rate limiting login (5x/IP+email), middleware `EnsureUserIsActive`, pembatasan rute `role:superadmin` & `permission:*`, otorisasi `FormRequest`, validasi ketat nominal/currency/IP/email/URL, proteksi penghapusan relasional. |
| **Konsistensi Data** | Transaksi DB untuk soft-delete user, anti-circular `parent_id` (`lockForUpdate()`), imutabilitas `CLT-*` & `SVC-*`, sinkronisasi `billing_cycle = null` untuk `one_time`, dan presisi `decimal(18,2)` tanpa floating point. |
| **Performa & UI** | Paginasi server-side (`10`/halaman) dengan query string, pencarian debounced 350ms, partial reload Inertia, loading indicator & proteksi duplicate submit (`form.processing`), Dark/Light mode tanpa flicker, responsive modal & drawer. |
| **Automated Testing** | Suite PHPUnit (`php artisan test --compact`) lulus penuh: **64 test cases / 843 assertions** mencakup `AuthenticationTest`, `ClientCrudTest`, `ServiceCategoryCrudTest`, `ServiceCatalogCrudTest`, `UserCrudTest`, `RoleCrudTest`, `PermissionCrudTest`, `InfraSourceCrudTest`, `InfraServerCrudTest`, `InertiaPagesTest`, dan `ExampleTest`. |
| **Code Quality & Build** | Laravel Pint lulus tanpa issue; Vite production build (`npm run build`) sukses mengompilasi 625 modul. |
| **Deployment** | Container-ready via `Dockerfile`, `docker-compose.yml`, Nginx/PHP-FPM, dan `deploy.sh` (`docs/docker-deployment.md`). |
