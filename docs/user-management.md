# User Management (User, Role, Permission)

Fitur manajemen akses dan pengguna dibangun menggunakan **Spatie Laravel Permission** (`^8.5`) dengan pola arsitektur berlapis **Controller → Service → Repository → Model**.

---

## 1. Skema Database & Model

### Migrasi
- `database/migrations/2026_11_29_230530_create_permission_tables.php`: Tabel standar Spatie (`permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`).
- `database/migrations/2026_11_29_230531_add_is_active_and_soft_deletes_to_users_table.php`: Menambahkan kolom `is_active` (`boolean`, default `true`) dan `deleted_at` (`softDeletes`) pada tabel `users`.

### Model & Konfigurasi
- `config/permission.php`: Memakai `App\Models\Permission` dan `App\Models\Role`.
- `app/Models/Permission.php`: Meng-extend `Spatie\Permission\Models\Permission` dengan `HasFactory` dan `#[Fillable(['name', 'guard_name'])]`.
- `app/Models/Role.php`: Meng-extend `Spatie\Permission\Models\Role` dengan `HasFactory` dan `#[Fillable(['name', 'guard_name'])]`.
- `app/Models/User.php`:
  - Menggunakan trait `HasFactory`, `HasRoles`, `Notifiable`, `SoftDeletes`.
  - Helper otorisasi akun: `canAssignRole(string $role)`, `canManageAccount(User $account)`, dan `canDeleteAccount(User $account)` (mencegah penghapusan akun sendiri maupun akun `superadmin`).

---

## 2. Arsitektur Repository & Service

Binding interface ke implementasi didaftarkan pada `bootstrap/providers.php` melalui `App\Providers\RepositoryServiceProvider` dan `App\Providers\ServiceServiceProvider`:

| Domain | Repository Interface → Implementasi | Service Interface → Implementasi |
| --- | --- | --- |
| User | `UserRepositoryInterface` → `UserRepository` | `UserServiceInterface` → `UserService` |
| Role | `RoleRepositoryInterface` → `RoleRepository` | `RoleServiceInterface` → `RoleService` |
| Permission | `PermissionRepositoryInterface` → `PermissionRepository` | `PermissionServiceInterface` → `PermissionService` |

---

## 3. Endpoint & Aturan Bisnis (`routes/web.php`)

Seluruh endpoint User Management berada di dalam middleware `['auth', 'role:superadmin']`:

### Users (`/users`)
- `GET /users` (`users.index`): Daftar user terpaginasi (`10` per halaman) dengan filter server-side `search` (nama/email), `role`, dan `status` (`active` / `inactive`).
- `POST /users` (`users.store`, `StoreUserRequest`): Membuat user baru dengan validasi `name`, `email` unik, `password` terkonfirmasi (`Password::default()`), `role` (`web`), dan `is_active`, lalu menetapkan satu role via `syncRoles([$role])`.
- `PUT /users/{user}` (`users.update`, `UpdateUserRequest`): Memperbarui data user dan role. Password bersifat opsional saat edit. Melarang pengguna menonaktifkan atau mengubah role akunnya sendiri.
- `PATCH /users/{user}/status` (`users.status`, `UpdateUserStatusRequest`): Toggle status aktif/nonaktif akun; melarang penonaktifan akun sendiri.
- `DELETE /users/{user}` (`users.destroy`, `DestroyUserRequest`): Mengatur `is_active = false` dan melakukan soft-delete dalam transaksi DB; menolak penghapusan diri sendiri atau akun ber-role `superadmin` (`403 Forbidden`).

### Roles (`/roles`)
- `GET /roles` (`roles.index`): Daftar role guard `web` beserta daftar permission, `permissions_count`, dan `users_count`.
- `POST /roles` (`roles.store`): Membuat role baru (`web`) dan menyinkronkan array `permissions` (`syncPermissions`).
- `PUT /roles/{role}` (`roles.update`): Memastikan `guard_name === 'web'`, memperbarui nama unik role, dan menyinkronkan permission.
- `DELETE /roles/{role}` (`roles.destroy`): Memastikan `guard_name === 'web'` dan melarang penghapusan role `superadmin` (mengembalikan flash `error`).

### Permissions (`/permissions`)
- `GET /permissions` (`permissions.index`): Daftar semua permission guard `web` terurut berdasarkan `name`.
- `POST /permissions` (`permissions.store`): Membuat permission baru dengan `guard_name = 'web'` dan nama unik (maks 125 karakter).
- `PUT /permissions/{permission}` (`permissions.update`): Memastikan `guard_name === 'web'` dan memperbarui nama unik permission.
- `DELETE /permissions/{permission}` (`permissions.destroy`): Memastikan `guard_name === 'web'` dan menghapus permission.

---

## 4. Antarmuka Vue (`resources/js/pages/`)

- **`Users/Index.vue`**: Tabel `.gv-data-table` dengan pencarian debounced (`350ms`), filter role & status, paginasi server-side, switch toggle status inline, modal Create/Edit/View, toggle lihat password, konfirmasi SweetAlert, guard perubahan belum disimpan, dan dukungan dark mode.
- **`Roles/Index.vue`**: Tabel berbasis `RdataTB` (`/assets/js/data-table.js`), filter pencarian & guard, modal Create/Edit/View dengan pencarian permission, tombol `Pilih Semua`, pengelompokan checkbox permission per section (`Umum`, `User Management`, `Lainnya`), serta dukungan dark mode.
- **`Permissions/Index.vue`**: Tabel berbasis `RdataTB`, filter pencarian & guard, modal Create/Edit/View, aksi hapus dengan konfirmasi SweetAlert, serta dukungan dark mode.

---

## 5. Seeders & Pengujian

### Seeders (`database/seeders/`)
- **`PermissionSeeder.php`**: Membuat 13 permission dasar (`view dashboard`, serta `view/create/update/delete` untuk `users`, `roles`, dan `permissions`).
- **`RoleSeeder.php`**: Membuat role `superadmin` (seluruh permission), `admin` (`view dashboard`, `view users`), dan `user` (`view dashboard`).
- **`UserSeeder.php`**: Membuat akun default:
  - `superadmin@rancanghub.test` (`superadmin`, password: `password`)
  - `admin@rancanghub.test` (`admin`, password: `password`)
  - `user@rancanghub.test` (`user`, password: `password`)
- **`DummyUserSeeder.php`** *(dijalankan `DatabaseSeeder` pada environment `local` / `testing`)*: Membuat akun contoh `superadmin@example.com`, `admin@example.com`, dan `user@example.com` (password: `Password123!`).

### Pengujian Feature
- `tests/Feature/UserCrudTest.php`: Otorisasi superadmin-only, paginasi & filter server-side, create/update single role, toggle status, proteksi hapus diri sendiri & superadmin lain.
- `tests/Feature/RoleCrudTest.php`: Otorisasi superadmin-only, validasi & guard `web`, create/update + sync permissions, larangan hapus role `superadmin`, hapus custom role.
- `tests/Feature/PermissionCrudTest.php`: Otorisasi superadmin-only, validasi unik & guard `web`, CRUD permission.
