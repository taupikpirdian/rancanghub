# Autentikasi (Login & Logout)

Sistem autentikasi berbasis session Laravel yang terintegrasi penuh dengan Inertia.js dan proteksi status akun aktif.

---

## 1. Route & Proteksi Akses (`routes/web.php`)

| Method | URI | Name | Middleware | Controller / Target |
| --- | --- | --- | --- | --- |
| `GET` | `/login` | `login` | `guest` | `AuthenticatedSessionController@create` |
| `POST` | `/login` | `login.store` | `guest` | `AuthenticatedSessionController@store` |
| `POST` | `/logout` | `logout` | `auth` | `AuthenticatedSessionController@destroy` |
| `GET` | `/` | `home` | `auth` | `Dashboard/Index` |
| `GET` | `/about` | `about` | `auth` | `About` |

- Pengunjung yang belum login saat mengakses `/`, `/about`, `/users`, `/roles`, atau `/permissions` diarahkan ke `/login` dengan `url.intended` tersimpan di session.
- Pengguna yang sudah login saat mengakses `/login` diarahkan kembali ke `/` (`$middleware->redirectUsersTo(fn () => route('home'))` pada `bootstrap/app.php`).

---

## 2. Alur Login, Rate Limiting, & Logout

### `app/Http/Requests/Auth/LoginRequest.php`
- **Validasi input**:
  - `email`: wajib, string, format email valid, maks 255 karakter.
  - `password`: wajib, string.
  - `remember`: opsional, boolean.
- **Rate Limiting**: Maksimal **5 percobaan gagal** per kombinasi `email` (lowercase) + IP. Percobaan ke-6 ditolak dengan pesan timeout dalam detik (60 detik).
- **Kredensial & Status Aktif**: `Auth::guard('web')->attempt(...)` mensyaratkan `is_active => true` (dan user tidak dalam status soft-deleted). Akun nonaktif atau terhapus ditolak dengan pesan `Email atau password salah, atau akun tidak aktif.`.

### `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `create()`: Merender komponen Inertia `Auth/Login` dengan prop `loginUrl`.
- `store(LoginRequest $request)`: Mengautentikasi user, me-regenerate session ID, lalu redirect ke `intended(route('home', absolute: false))`.
- `destroy(Request $request)`: Logout guard `web`, invalidate session, regenerate CSRF token, lalu redirect ke route `login`.

---

## 3. Proteksi Sesi Akun Aktif & Reverse Proxy

### `app/Http/Middleware/EnsureUserIsActive.php`
Didaftarkan pada group middleware `web` di `bootstrap/app.php`. Jika user yang sedang login memiliki `$user->is_active === false`, middleware langsung melakukan logout, invalidasi session, regenerasi token, dan redirect ke `/login` dengan error key `account` (`EnsureUserIsActive::MESSAGE`).

### Dukungan Reverse Proxy (`bootstrap/app.php`)
Konfigurasi `$middleware->trustProxies(at: '*', headers: ...)` memastikan protokol HTTPS (`X-Forwarded-Proto`) dan host proxy dipertahankan saat redirect ke `/login` maupun kembali ke `/`.

---

## 4. Antarmuka Login (`resources/js/pages/Auth/Login.vue`)

- Menggunakan `AuthLayout.vue` dengan layout dua panel responsif (panel brand di kiri, card login di kanan).
- Menampilkan notice error akun (`page.props.errors?.account`) saat sesi diputus oleh `EnsureUserIsActive`.
- Menyediakan input email, password dengan tombol toggle lihat/sembunyi, checkbox `Ingat saya`, error validasi per field, serta dukungan dark mode (`farol_theme`).

---

## 5. Pengujian (`tests/Feature/AuthenticationTest.php`)

Mencakup skenario:
- Redirect guest dari `/` dan `/about` ke `/login`.
- Render halaman Inertia `Auth/Login`.
- Preservasi URL `https://` saat di belakang reverse proxy untuk redirect `/login` dan `/`.
- Redirect user terautentikasi dari `/login` ke `/`.
- Login berhasil dengan cookie `remember`, akses ke `/`, dan logout membersihkan session.
- Penolakan password salah tanpa meng-flash password lama (`_old_input.password`).
- Penolakan login untuk user `is_active = false` dan user soft-deleted.
- Validasi field kosong/format email dan rate limiting setelah 5 kali gagal.
- Terminasi sesi aktif ketika `is_active` diubah menjadi `false`.
- Verifikasi hasil seeder (`DatabaseSeeder`).
