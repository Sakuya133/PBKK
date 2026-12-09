# ShopEase — Authentication System (CodeIgniter 4)

| | |
|---|---|
| Nama | Ida Bagus Gde Dimas Sutha Maha |
| NRP | 5025241218 |
| Kelas | PBKK X |
| Framework | CodeIgniter 4.7.7 (PHP 8.3, MariaDB 11) |

## 1. Deskripsi dan Posisi di Roadmap

Minggu ini ShopEase mendapat sistem autentikasi: registrasi, login, session, role, logout, dan `AuthFilter`. Pekerjaan melanjutkan landing page Minggu 10 yang tidak diubah. Folder Minggu 10 disalin ke `minggu-11-ci4-auth/`.

| Minggu | Isi | Status |
|---|---|---|
| 10 | Landing page: routing, controller, view, katalog read-only | Selesai |
| **11** | **Autentikasi: registrasi, login, logout, role, filter, dashboard** | **Tugas ini** |
| Berikutnya | Keranjang, checkout, pesanan | Belum |

Struktur tabel, aturan validasi, pesan error, flash message, route, dan perilaku filter mengikuti Hands-On Lab (HOL). Bagian yang bukan dari HOL diberi label "tambahan". Urutan langkah pada bagian 4 mengikuti penomoran HOL (pengujian bagian 12, role bagian 13, checklist bagian 14).

Cara menjalankan:

```bash
cd minggu-11-ci4-auth
cp .env.example .env && cp shopease/env.example shopease/.env   # isi kata sandi
docker compose up -d --build
docker compose exec php composer install
docker compose exec php php spark migrate
docker compose exec php php spark db:seed DatabaseSeeder
docker compose exec php php spark serve --host 0.0.0.0 --port 8080
```

Database memakai container sendiri (`auth-db`, port host 3309, database `db_shopease`).

PHP berjalan di container Docker (`auth-php`), bukan PHP lokal. Komputer ini tidak memiliki PHP dan `sudo` meminta kata sandi, sehingga PHP, Composer, dan MariaDB dijalankan lewat Docker Compose. Container Minggu 10 (`shopease-php`) juga memakai port host 8080 untuk `php spark serve`. Hentikan dulu sebelum menjalankan Minggu 11 dengan `docker compose stop` di folder `minggu-10-ci4-shopease`, supaya port 8080 kosong.

## 2. Alur Registrasi dan Login

```mermaid
sequenceDiagram
    autonumber
    actor B as Browser
    participant R as Routes.php
    participant F as Filter (csrf, sessiontimeout, throttle)
    participant A as AuthController
    participant M as UserModel
    participant D as MariaDB
    participant S as Session
    B->>R: POST /login (email, password, token CSRF)
    R->>F: cek CSRF, idle timeout, batas 10 per menit
    F->>A: authenticate()
    A->>A: trim + lowercase email, validasi
    A->>M: findByEmail()
    M->>D: SELECT * FROM users WHERE email = ?
    D-->>M: baris user atau kosong
    A->>A: password_verify (hash palsu jika user tidak ada)
    alt gagal
        A->>M: tambah failed_login_attempts, kunci pada ke-5
        A->>D: INSERT auth_logs (login_failed / locked)
        A-->>B: redirect /login + "Email atau password salah."
    else berhasil
        A->>S: regenerate(true), simpan user_id, name, email, role, last_activity
        A->>D: INSERT auth_logs (login_success)
        A-->>B: redirect sesuai role (/admin, /operator, /)
    end
    B->>R: GET /admin
    R->>F: AuthFilter auth:admin
    F->>S: isLoggedIn dan role?
    F-->>B: lolos, atau redirect /login atau / dengan flash
```

## 3. Struktur Berkas Utama

```
app/Controllers/AuthController.php         register, store, login, authenticate, logout
app/Controllers/AccountController.php      ringkasan, profil, ubah password
app/Controllers/Admin/{Dashboard,Users,Logs}Controller.php
app/Controllers/Operator/DashboardController.php
app/Filters/{AuthFilter,SessionTimeout,Throttle}.php
app/Models/{UserModel,AuthLogModel}.php
app/Helpers/auth_helper.php                safe_redirect(), current_user(), role_home()
app/Database/Migrations/                   users (HOL), + 2 migration tambahan
app/Database/Seeds/UserSeeder.php          akun uji
```

## 4. Langkah Implementasi Sesuai HOL

### Langkah 1. Siapkan project dan database

Folder Minggu 10 disalin tanpa `vendor/`, `.env`, dan isi `writable/`. Container database baru memakai port 3309.

### Langkah 2. Tabel `users` persis HOL

Migration `CreateUsers` dari Minggu 10 diubah agar sama dengan HOL. Kolom `id` menjadi `id_user`, `password_hash` menjadi `password`, `is_active` dihapus, role bertambah `operator`, dan kolom `address` ditambahkan.

```php
'id_user' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
'name'    => ['type' => 'VARCHAR', 'constraint' => 100],
'email'   => ['type' => 'VARCHAR', 'constraint' => 100],
'password'=> ['type' => 'VARCHAR', 'constraint' => 255],
'role'    => ['type' => 'ENUM', 'constraint' => ['customer', 'admin', 'operator'], 'null' => false, 'default' => 'customer'],
'phone'   => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
'address' => ['type' => 'TEXT', 'null' => true],
// created_at, updated_at DATETIME; PRIMARY KEY id_user; UNIQUE email
```

Foreign key `carts.user_id`, `addresses.user_id`, dan `orders.user_id` kini mengarah ke `users(id_user)`. Tabel `payments` pada Minggu 10 tidak punya kolom `verified_by`, sehingga tidak ada FK yang perlu diubah di sana.

![DESCRIBE users](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/t02-describe-users.png)

Kolom milik saya ada di migration terpisah supaya struktur inti tetap sama dengan modul (lihat bagian 5, bagian D).

### Langkah 3. `UserModel`

```php
protected $table = 'users';
protected $primaryKey = 'id_user';
protected $returnType = 'array';
protected $allowedFields = ['name', 'email', 'password', 'role', 'phone', 'address',
                            'failed_login_attempts', 'locked_until']; // dua kolom terakhir: tambahan
protected $useTimestamps = true;
protected $dateFormat = 'datetime';
```

### Langkah 4. Routes

```php
$routes->get('register', 'AuthController::register', ['as' => 'register']);
$routes->post('register', 'AuthController::store', ['as' => 'register.store']);
$routes->get('login', 'AuthController::login', ['as' => 'login']);
$routes->post('login', 'AuthController::authenticate', ['as' => 'login.post', 'filter' => 'throttle:10']);
$routes->post('logout', 'AuthController::logout', ['as' => 'logout']);   // hanya POST + CSRF
```

![php spark routes](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/t01-spark-routes.png)

### Langkah 5. Registrasi: `register()` dan `store()`

Aturan validasi berada di `Config\Validation`:

```php
'name'             => 'required|min_length[3]|max_length[100]',
'email'            => 'required|valid_email|max_length[100]|is_unique[users.email]',
'password'         => 'required|min_length[8]',
'password_confirm' => 'required|matches[password]',
```

Pesan validasi mengikuti HOL:

| Field | Aturan | Pesan |
|---|---|---|
| name | `required` | Nama wajib diisi. |
| name | `min_length[3]` | Nama minimal 3 karakter. |
| email | `required` | Email wajib diisi. |
| email | `valid_email` | Format email tidak valid. |
| email | `is_unique[users.email]` | Email sudah terdaftar. |
| password | `required` | Password wajib diisi. |
| password | `min_length[8]` | Password minimal 8 karakter. |
| password_confirm | `required` | Konfirmasi password wajib diisi. |
| password_confirm | `matches[password]` | Konfirmasi password tidak sama. |

Tambahan: `max_length` pada nama dan email, serta field `phone` dan `address` yang opsional (telepon divalidasi dengan regex nomor Indonesia).

`store()` membersihkan nama (trim) dan email (`strtolower(trim())`), memvalidasi, lalu menyimpan password sebagai hash. Role selalu `customer` dari server dan tidak pernah dibaca dari form. `phone` dan `address` diambil dari form.

```php
$id = $this->users->insert([
    'name' => $data['name'], 'email' => $data['email'],
    'password' => password_hash($data['password'], PASSWORD_DEFAULT),
    'role' => 'customer', 'phone' => $phone, 'address' => $address,
], true);
```

### Langkah 6. View registrasi

Halaman memakai layout ShopEase Minggu 10 (bukan HTML terpisah dengan CDN). Form berisi nama, email, password, konfirmasi, serta telepon dan alamat (opsional). Error tampil per field dan input lama dikembalikan, kecuali password.

![Form registrasi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/r01-register.png)

Validasi gagal menampilkan pesan di bawah tiap field.

![Registrasi gagal validasi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/r02-register-validasi-gagal.png)

Email yang sudah terdaftar ditolak oleh `is_unique`.

![Email duplikat](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/r03-register-email-duplikat.png)

Registrasi sukses diarahkan ke halaman login dengan pesan "Registrasi berhasil. Silakan login." Pengguna tidak langsung login.

![Registrasi sukses](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/r04-register-sukses-ke-login.png)

### Langkah 7. Login: `login()` dan `authenticate()`

Setelah email dan password cocok, session diganti id-nya (`regenerate(true)`) lalu identitas disimpan.

```php
session()->regenerate(true);              // cegah session fixation
session()->set([
    'isLoggedIn' => true, 'user_id' => (int) $user['id_user'],
    'name' => $user['name'], 'email' => $user['email'],
    'role' => $user['role'], 'last_activity' => time(),
]);
return redirect()->to($tujuan ?? role_home($user['role']));   // admin /admin, operator /operator, customer /
```

### Langkah 8. View login

![Halaman login](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/l01-login.png)

Validasi login: email `required|valid_email`, password `required`. Login gagal selalu menampilkan "Email atau password salah.", baik password salah maupun email tidak terdaftar.

![Login gagal generik](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/l02-login-gagal-generik.png)

### Langkah 9. Logout

Logout hanya lewat `POST /logout` dengan token CSRF. Request GET menghasilkan 404. Kejadian dicatat ke `auth_logs` lebih dulu, lalu session dihancurkan dan diredirect ke `/login` dengan pesan "Anda berhasil logout."

```php
$this->logs->record('logout', (int) session('user_id'), (string) session('email'));   // sebelum destroy
session()->remove(array_keys($_SESSION ?? []));
session()->destroy();
session()->start();   // sesi baru yang bersih agar pesan flash tidak hilang (dilewati di lingkungan testing)
return redirect()->to(url_to('login'))->with('success', 'Anda berhasil logout.');
```

![Setelah logout](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/o01-logout.png)

### Langkah 10. `AuthFilter`

`auth` tanpa argumen berarti cukup login. `auth:admin` atau `auth:operator,admin` membatasi role. Alias didaftarkan di `Config/Filters.php`.

```php
if (! $session->get('isLoggedIn')) {
    return redirect()->to(login_url_for($tujuan))->with('error', 'Silakan login terlebih dahulu.');
}
if (! empty($arguments) && ! in_array($session->get('role'), $arguments, true)) {
    return redirect()->to('/')->with('error', 'Kamu tidak punya akses ke halaman itu.');
}
```

### Langkah 11. Group route terlindungi dan dashboard

```php
$routes->group('admin', ['namespace' => 'App\Controllers\Admin', 'filter' => 'auth:admin'], ...);
$routes->group('operator', ['namespace' => 'App\Controllers\Operator', 'filter' => 'auth:operator,admin'], ...);
$routes->get('akun', 'AccountController::index', ['filter' => 'auth:customer']);
```

Customer yang membuka `/admin` dikembalikan ke beranda dengan pesan.

![Customer ke admin ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/l05-customer-akses-admin-ditolak.png)

Dashboard admin dan operator:

![Dashboard admin](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/l06-admin-dashboard.png)

![Dashboard operator](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/l07-operator-dashboard.png)

### Langkah 12. Pengujian

Delapan skenario HOL dan tambahan ada di bagian 8.

![PHPUnit](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/t05-phpunit.png)

### Langkah 13. Membuat akun admin dan operator (cara HOL)

Pendaftar publik selalu `customer`. Admin dan operator dibuat dengan registrasi biasa lalu mengubah role lewat SQL.

```sql
UPDATE users SET role = 'operator' WHERE email = 'operator.hol@shopease.test';
```

![Registrasi lalu UPDATE role](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/t04-update-role-sql.png)

Untuk keperluan uji, akun admin, operator, dan customer juga dibuat oleh `UserSeeder`. Password selalu disimpan sebagai hash bcrypt.

![Hash password di database](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/t03-password-hash.png)

## 5. Pengembangan Tambahan (A sampai F)

### A. Integrasi dengan landing page

- Navbar tamu: tombol Masuk dan Daftar.
- Navbar login: dropdown berisi nama, badge role, Profil, Ubah Password, Dashboard sesuai role, dan Keluar (form POST).
- Tombol "Tambah ke Keranjang": tamu diarahkan ke login dengan `redirect_to`, customer melihat tooltip "Keranjang tersedia di praktikum berikutnya".
- Pencegah open redirect, hanya path internal yang diterima:

```php
function safe_redirect(?string $path): ?string
{
    if ($path === null || $path === '' || strlen($path) > 255) return null;
    if ($path[0] !== '/' || (isset($path[1]) && ($path[1] === '/' || $path[1] === '\\'))) return null;
    if (preg_match('/[\x00-\x1F\x7F\\\\]/', $path) === 1) return null;
    $bagian = parse_url($path);
    if ($bagian === false || isset($bagian['scheme']) || isset($bagian['host'])) return null;
    return preg_match('#^/(login|register|logout)(/|\?|$)#', $path) ? null : $path;
}
```

![Customer di beranda dengan navbar login](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/l04-customer-beranda-navbar-login.png)

### B. Dashboard customer (`/akun`)

Ringkasan akun, edit profil (nama, telepon dengan regex nomor Indonesia, alamat), dan ubah password. Aturan ubah password: password lama harus benar, password baru berbeda dari yang lama, minimal 8 karakter, mengandung huruf dan angka, dan tidak ada pada 20 password paling umum (`app/Data/common_passwords.php`). Setelah berhasil, session di-regenerate.

![Profil](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/a01-akun-profil.png)

![Ubah password gagal](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/a02-ubah-password-gagal.png)

![Ubah password sukses](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/a03-ubah-password-sukses.png)

### C. Manajemen pengguna oleh admin (`/admin/users`)

Daftar dengan pencarian dan pagination, tanpa kolom password. Perubahan role lewat form POST dengan dialog konfirmasi. Aturan dijaga di model, bukan hanya di tampilan:

```php
public function changeRole(int $actorId, int $targetId, string $newRole): array
{
    if (! in_array($newRole, self::ROLES, true)) return ['ok' => false, 'message' => 'Role tidak valid.'];
    if ($actorId === $targetId) return ['ok' => false, 'message' => 'Kamu tidak bisa mengubah role dirimu sendiri.'];
    $target = $this->find($targetId);
    // ...
    if ($target['role'] === 'admin' && $newRole !== 'admin' && $this->where('role', 'admin')->countAllResults() <= 1) {
        return ['ok' => false, 'message' => 'Admin terakhir tidak bisa diubah rolenya.'];
    }
    $this->update($targetId, ['role' => $newRole]);
    return ['ok' => true, /* ... */];
}
```

Setiap perubahan dicatat di `auth_logs` dengan detail JSON `{by, from, to}`.

![Daftar pengguna](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/u01-admin-users.png)

![Konfirmasi ubah role](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/u02-ubah-role-konfirmasi.png)

### D. Keamanan login

- Pesan gagal selalu "Email atau password salah." Untuk email tidak terdaftar, `password_verify` tetap dijalankan terhadap hash palsu agar waktu respons mirip.
- Lockout lima gagal berturut-turut selama 5 menit, tanpa membocorkan apakah email terdaftar. Ada dua lapis:
  1. Cache: percobaan gagal dihitung per kombinasi email (huruf kecil) dan IP, juga untuk email yang tidak terdaftar. Pesan terkunci identik untuk email terdaftar maupun tidak.
  2. Database: migration tambahan `failed_login_attempts` dan `locked_until` mengunci akun yang ada. Penghitung di-reset setelah login sukses. Selama terkunci, password benar pun ditolak.

```php
const PESAN_KUNCI = ' Terlalu banyak percobaan, coba lagi beberapa menit.';
// ...
if ($jumlah >= self::MAKS_GAGAL || $dbJumlah >= self::MAKS_GAGAL) {
    cache()->save($this->kunciCache('kunci', $email), 1, 300);   // berlaku untuk email apa pun
    if ($user) {
        $this->users->update($id, ['failed_login_attempts' => 0, 'locked_until' => $sampai]);
    }
    $this->logs->record('locked', $id, $email, ['locked_until' => $sampai]);
    return self::PESAN_KUNCI;
}
```

![Login terkunci](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/l03-login-terkunci.png)

- Throttler CI4 membatasi `POST /login` maksimal 10 per menit per IP (`throttle:10`).
- Tabel tambahan `auth_logs` (id, user_id, email_attempted, event, ip_address, user_agent, detail JSON, created_at). Event: `login_success`, `login_failed`, `locked`, `logout`, `register`, `password_changed`, `role_changed`. Admin melihatnya di `/admin/logs` dengan filter event.

![Log autentikasi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/u03-admin-logs.png)

- Idle timeout 30 menit lewat filter global `SessionTimeout`:

```php
if ($terakhir > 0 && (time() - $terakhir) > self::IDLE_SECONDS) {   // 1800 detik
    $session->remove(array_keys($_SESSION ?? []));
    $session->regenerate(true);
    (new AuthLogModel())->record('logout', $userId, $email, ['reason' => 'idle_timeout']);
    return redirect()->to('/login')->with('error', 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
}
$session->set('last_activity', time());
```

- Cookie session: `httponly = true` dan `SameSite = Lax` (default `Config\Cookie`). Atribut `secure` bernilai `false` di development karena memakai HTTP. Di production dengan HTTPS, atur `cookie.secure = true` pada `.env`.
- Field password tidak disimpan ke flash input (`flash_old_input()`), termasuk saat throttler menolak.

### E. Dashboard admin dan operator

Dashboard admin berisi kartu jumlah user per role, grafik batang registrasi 7 hari terakhir, dan 10 log terbaru. Dashboard operator berisi placeholder antrean pesanan dan info akun.

### F. Akses ditolak yang ramah

Role tidak sesuai dikembalikan ke beranda dengan pesan "Kamu tidak punya akses ke halaman itu." (lihat gambar `l05`).

### Tampilan mobile

![Login mobile](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/m01-mobile-login.png)

![Navbar login mobile](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-11-ci4-auth/docs/images/m02-mobile-navbar-login.png)

## 6. Hak Akses per Role

Kebijakan: admin boleh membuka `/operator` sebagai pengawas. Operator tidak boleh membuka `/admin`. Dashboard `/akun` khusus customer. Profil dan ubah password terbuka untuk semua role yang login.

| Halaman | Tamu | Customer | Operator | Admin |
|---|---|---|---|---|
| `/`, `/about`, `/contact`, `/katalog`, `/produk/...` | Ya | Ya | Ya | Ya |
| `/login`, `/register` | Ya | Dialihkan ke beranda | Dialihkan ke `/operator` | Dialihkan ke `/admin` |
| `POST /logout` | Dialihkan ke login | Ya | Ya | Ya |
| `/akun` (ringkasan), `/akun/keranjang` | Ke login | Ya | Ditolak | Ditolak |
| `/akun/profil`, `/akun/password` | Ke login | Ya | Ya | Ya |
| `/operator` | Ke login | Ditolak | Ya | Ya |
| `/admin`, `/admin/users`, `/admin/logs` | Ke login | Ditolak | Ditolak | Ya |

Ditolak berarti redirect ke beranda dengan pesan. Ke login berarti redirect ke `/login?redirect_to=...`.

## 7. Keamanan

| Ancaman | Mitigasi |
|---|---|
| Brute force password | Lockout 5 gagal = 5 menit, throttle 10 per menit per IP, log `login_failed` dan `locked` |
| User enumeration | Pesan gagal generik, `password_verify` dengan hash palsu, dan lockout cache per email + IP yang juga berlaku untuk email tidak terdaftar, sehingga pesan terkunci sama untuk keduanya. Sisa celah kecil: akun yang dikunci oleh percobaan dari IP lain terlihat terkunci bagi IP yang belum mencoba |
| Session fixation | `session()->regenerate(true)` setelah login dan ganti password, `session()->destroy()` saat logout |
| Session tidak aktif | Idle timeout 30 menit, cookie `httponly` dan `SameSite=Lax` |
| CSRF | Filter `csrf` global, logout hanya POST dengan token |
| Open redirect | `safe_redirect()` hanya menerima path internal |
| Privilege escalation lewat form | Role diabaikan di registrasi dan profil, `allowedFields` dikontrol, route admin dilindungi `auth:admin`, admin tidak bisa mengubah role dirinya |
| Penyimpanan password | `password_hash` bcrypt, tidak pernah ditampilkan atau dicatat |
| XSS | Semua keluaran memakai `esc()` |

## 8. Pengujian

PHPUnit memakai `FeatureTestTrait` dan `DatabaseTestTrait` pada database `db_shopease_test`. Hasil: 97 tes, 296 assertion, lulus. Playwright (Chromium): 22 tes lulus, termasuk uji lebar 360, 768, 1024, dan 1440 px untuk halaman login, registrasi, akun, dan admin.

| No | Skenario | Diharapkan | Hasil |
|---|---|---|---|
| 1 | Registrasi data valid (HOL 1) | User tersimpan, redirect ke `/login` | Lulus |
| 2 | Email duplikat (HOL 2) | Ditolak, "Email sudah terdaftar." | Lulus |
| 3 | Password kurang dari 8 (HOL 3) | Ditolak, user tidak tersimpan | Lulus |
| 4 | Konfirmasi password beda (HOL 4) | Ditolak | Lulus |
| 5 | Login benar (HOL 5) | Session terisi, redirect sesuai role | Lulus |
| 6 | Login salah (HOL 6) | Session kosong, pesan generik | Lulus |
| 7 | Logout (HOL 7) | Session berakhir | Lulus |
| 8 | Halaman terlindungi tanpa login (HOL 8) | Redirect ke `/login` | Lulus |
| 9 | Password tersimpan sebagai hash | `password_verify` true, bukan plaintext | Lulus |
| 10 | Kirim `role=admin` saat registrasi | Role tetap customer | Lulus |
| 11 | Customer ke `/admin` | Ditolak, kembali ke beranda | Lulus |
| 12 | Operator ke `/admin` | Ditolak | Lulus |
| 13 | Admin ke `/operator` | Diizinkan (kebijakan pengawas) | Lulus |
| 14 | Lima gagal login, lalu password benar | Terkunci, login tetap ditolak | Lulus |
| 15 | Kunci kedaluwarsa lalu login benar | Berhasil, penghitung di-reset | Lulus |
| 16 | Logout lewat GET | 404 | Lulus |
| 17 | POST tanpa CSRF | Ditolak (`SecurityException`) | Lulus |
| 18 | `redirect_to=https://evil.com`, `//evil.com`, `javascript:` | Diabaikan, ke beranda | Lulus |
| 19 | Admin menurunkan role dirinya | Ditolak, role tetap admin | Lulus |
| 20 | Menurunkan admin terakhir | Ditolak oleh `UserModel::changeRole` | Lulus |
| 21 | Ubah password dengan password lama salah | Ditolak | Lulus |
| 22 | Password baru umum, tanpa angka, sama dengan lama | Ditolak | Lulus |
| 23 | Sesi idle lebih dari 30 menit | Logout otomatis, pesan "Sesi berakhir" | Lulus |
| 24 | Login lebih dari 10 per menit | Ditolak throttler | Lulus |
| 25 | Password tidak masuk flash input | Hanya email yang kembali | Lulus |
| 26 | Semua event tercatat di `auth_logs` | 7 event ada | Lulus |
| 27 | Email tidak terdaftar gagal 5 kali | Pesan terkunci sama persis dengan email terdaftar | Lulus |
| 28 | Kunci cache berlaku per email dan IP | Email lain dari IP yang sama belum terkunci | Lulus |
| 29 | Pesan validasi registrasi dan flash | Sama dengan teks HOL | Lulus |
| 30 | `phone` dan `address` pada registrasi | Tersimpan | Lulus |

Pengujian admin terakhir (no. 20) dilakukan langsung pada model, karena lewat HTTP satu-satunya cara menurunkan admin terakhir adalah menurunkan diri sendiri, yang sudah ditolak lebih dulu (no. 19).

## 9. Checklist Keberhasilan HOL

Butir disusun dari syarat wajib pada brief tugas.

- [x] Tabel `users` sama dengan HOL (id_user, name, email UNIQUE, password, role ENUM, phone, address, timestamp)
- [x] FK tabel lain mengarah ke `users(id_user)`
- [x] `UserModel` sesuai HOL
- [x] `AuthController`: register, store, login, authenticate, logout
- [x] Validasi registrasi (nama 3 sampai 100, email valid dan unik, password minimal 8, konfirmasi cocok)
- [x] Email dinormalisasi dan role selalu `customer` dari server
- [x] Routes register dan login (GET dan POST), logout hanya POST dengan CSRF
- [x] `AuthFilter` dengan alias `auth`, belum login ke `/login`, role tidak sesuai ditolak
- [x] Group `admin` dan `operator` dengan dashboard masing-masing
- [x] Redirect setelah login sesuai role
- [x] `session()->regenerate(true)` setelah login
- [x] Password tersimpan sebagai hash
- [x] Akun admin dan operator dibuat lewat seeder dan lewat cara `UPDATE` (bukti SQL)
- [x] Delapan skenario uji HOL lulus
- [x] Pesan validasi dan flash message sama dengan HOL
- [x] Session menyimpan `isLoggedIn`, `user_id`, `name`, `email`, `role`
- [x] Logout memakai `session()->destroy()` dan kejadian dicatat sebelum destroy
- [x] `BaseController` memuat helper `url` dan `form` (ditambah `shop` dan `auth`)

## 10. Akun Uji (Khusus Development)

| Role | Email | Password |
|---|---|---|
| Admin | admin@shopease.test | Admin12345 |
| Operator | operator@shopease.test | Operator12345 |
| Customer | customer@shopease.test | Customer12345 |

Akun ini dibuat oleh `UserSeeder` dan hanya untuk development. Jangan dipakai di production.

## 11. Kendala dan Solusi

| Kendala | Solusi |
|---|---|
| Tabel `users` Minggu 10 berbeda dari HOL (`id`, `password_hash`, `is_active`, tanpa `address` dan `operator`) | Migration diubah dan semua FK diarahkan ke `id_user`. Minggu 10 tidak disentuh karena folder baru |
| `payments.verified_by` pada brief tidak ada di skema Minggu 10 | Tidak ada FK yang perlu diubah, dicatat di langkah 2 |
| Rute lama `/akun/masuk` dan `/admin` berupa placeholder | Diganti route autentikasi dan group terlindungi. Tes placeholder diganti tes login dan register |
| Flash `withInput()` ikut menyimpan password ke sesi | Dibuat `flash_old_input()` yang membuang field password, dipakai juga oleh throttler |
| Batas throttler 10 per menit dapat menggagalkan urutan uji Playwright yang banyak login | Cache dikosongkan sebelum setiap blok login pada uji |
| Pesan flash hilang setelah `session()->destroy()`, dan `destroy()` tidak berbuat apa-apa di lingkungan testing | Data dikosongkan dengan `remove()`, lalu `destroy()` dan `session()->start()` agar sesi baru menampung flash |
| Pesan akun terkunci membocorkan email terdaftar | Lockout cache per email + IP yang berlaku untuk semua email, dengan pesan yang sama |
| Pada FeatureTestTrait `$_SESSION` direset tiap request | Tes yang butuh beberapa langkah memakai `withSession()` di setiap langkah |
| Overflow horizontal di `/admin/users` pada 360 px | Label `visually-hidden` yang `position: absolute` keluar dari `.table-responsive`. Diberi `position: relative` |
| Tombol Daftar turun baris di navbar saat berisi tombol login | `flex-lg-nowrap` pada area aksi, nama di tombol diringkas jadi nama depan |
| Nama bulan berbahasa Inggris pada `date('d M')` | Helper `tgl_id()` dengan nama bulan Indonesia |

## 12. Repositori

https://github.com/Sakuya133/PBKK/tree/master/minggu-11-ci4-auth
