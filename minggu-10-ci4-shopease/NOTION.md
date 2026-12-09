# ShopEase — Landing Page (Routing, Controller, View) dengan CodeIgniter 4

| | |
|---|---|
| Nama | Ida Bagus Gde Dimas Sutha Maha |
| NRP | 5025241218 |
| Kelas | PBKK <ISI_KELAS> |
| Framework | CodeIgniter 4.7.7 (PHP 8.3, MariaDB 11) |

## 1. Deskripsi

ShopEase adalah toko online fiktif. Tugas ini mengerjakan landing page publiknya: beranda, tentang, kontak, katalog, kategori, dan detail produk. Halaman bersifat baca saja. Keranjang, login, dan admin baru berupa placeholder "Segera hadir".

Dokumen PRD tidak tersedia saat pengerjaan. Kolom tabel dan daftar halaman diturunkan dari brief tugas. Hal ini dicatat jujur pada bagian Kendala.

| Elemen PRD (dari brief) | Implementasi | Status |
|---|---|---|
| Landing page | `HomeController::index`, view `home/index` (carousel, keunggulan, kategori, unggulan, terbaru, terlaris, CTA) | Selesai |
| Tentang | `HomeController::about`, statistik dari database | Selesai |
| Kontak | `ContactController::index` dan `::send`, tabel `contact_messages` | Selesai |
| Katalog, pencarian, filter, urut | `CatalogController::index`, pagination 8 per halaman | Selesai |
| Kategori per slug | `CatalogController::category` | Selesai |
| Detail produk | `ProductController::detail` | Selesai |
| Skema database lengkap | 12 migration, seeder 5 kategori dan 20 produk | Selesai |
| Keranjang, checkout, login, admin | Route placeholder grup `akun` dan `admin` | Ditunda ke praktikum berikutnya |

## 2. Environment dan Cara Menjalankan

PHP tidak terpasang di komputer dan `sudo` meminta kata sandi. PHP, Composer, dan MariaDB dijalankan lewat Docker.

| Pada Materi | Dipakai | Alasan |
|---|---|---|
| XAMPP (Apache, PHP, MySQL) | Container `php:8.3-cli` dan `mariadb:11` | Tidak mengubah sistem host, versi tetap |
| Apache | `php spark serve` di port 8080 | Sesuai praktikum |
| phpMyAdmin | `mariadb` CLI di container | Cukup untuk memeriksa tabel |
| MySQL port 3306 | MariaDB port host 3308 | Menghindari bentrok port |
| Kata sandi di kode | `.env` (di-gitignore), contoh di `.env.example` | Rahasia tidak masuk repositori |

```bash
cd minggu-10-ci4-shopease
cp .env.example .env                 # lalu isi kata sandi
cp shopease/env.example shopease/.env   # sesuaikan database.default.password
docker compose up -d --build
docker compose exec php composer install
docker compose exec php php spark migrate
docker compose exec php php spark db:seed DatabaseSeeder
docker compose exec php php spark serve --host 0.0.0.0 --port 8080
```

Buka http://localhost:8080/. Tes: `docker compose exec php vendor/bin/phpunit --no-coverage`. Screenshot: `cd e2e && npm install && npx playwright test`.

Konfigurasi `.env` CodeIgniter: `CI_ENVIRONMENT=development`, `app.baseURL=http://localhost:8080/`, `app.indexPage=''`, `app.appTimezone='Asia/Jakarta'`.

## 3. Alur Request

```mermaid
flowchart LR
    U[Browser] --> I[public/index.php]
    I --> R[Routes.php]
    R --> F{Filter}
    F -->|csrf, honeypot, throttle| C[Controller]
    C --> M[Model]
    M --> DB[(MariaDB)]
    C --> V[View + Layout]
    V --> CE[View Cell CategoryMenu]
    V --> P[Response HTML]
```

## 4. Database

```mermaid
erDiagram
    users ||--o{ carts : punya
    users ||--o{ addresses : punya
    users ||--o{ orders : membuat
    categories ||--o{ products : berisi
    carts ||--o{ cart_items : memuat
    products ||--o{ cart_items : dipilih
    addresses ||--o{ orders : tujuan
    orders ||--o{ order_items : memuat
    products ||--o{ order_items : dibeli
    orders ||--o{ payments : dibayar
    orders ||--o{ shipments : dikirim
    users { int id PK
        string name
        string email UK
        string password_hash
        string phone
        enum role
        bool is_active }
    categories { int id PK
        string name
        string slug UK
        text description
        string icon }
    products { int id PK
        int category_id FK
        string name
        string slug UK
        decimal price
        int stock
        int sold_count
        enum status
        bool is_featured }
    carts { int id PK
        int user_id FK
        enum status }
    cart_items { int id PK
        int cart_id FK
        int product_id FK
        int quantity
        decimal price }
    addresses { int id PK
        int user_id FK
        string recipient_name
        string city
        bool is_default }
    orders { int id PK
        int user_id FK
        int address_id FK
        string order_number UK
        decimal total_amount
        enum status }
    order_items { int id PK
        int order_id FK
        int product_id FK
        string product_name
        int quantity
        decimal subtotal }
    payments { int id PK
        int order_id FK
        string method
        decimal amount
        enum status }
    shipments { int id PK
        int order_id FK
        string courier
        string tracking_number
        enum status }
    contact_messages { int id PK
        string name
        string email
        string subject
        text message
        string ip_address }
```

Skema dibuat lewat 12 migration di `app/Database/Migrations` (Forge, termasuk foreign key dan unique key). Dua tambahan di luar daftar tabel brief:

- Kolom `products.sold_count` lewat migration terpisah `AddSoldCountToProducts` untuk bagian "produk terlaris".
- Kolom `categories.icon` untuk ikon kartu kategori.

Seeder `DatabaseSeeder` memanggil `CategorySeeder` dan `ProductSeeder`. Data ada di `ShopData`: 5 kategori dan 20 produk, 2 di antaranya `inactive`, dan beberapa bertanda `is_featured`. Gambar produk berupa SVG buatan sendiri di `public/uploads/products/` (generator `tools/make_images.php`). Dump database ada di `db/db_shopease.sql`.

![Migrate dan seed](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/t02-migrate-seed.png)

![Tabel database](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/t04-tabel-db.png)

## 5. Routing

Auto routing dimatikan. Semua route didaftarkan di `app/Config/Routes.php` dengan nama, dan tautan dibuat lewat `url_to()`.

| Method | URI | Handler | Nama |
|---|---|---|---|
| GET | `/` | `HomeController::index` | `home` |
| GET | `/about` | `HomeController::about` | `about` |
| GET | `/contact` | `ContactController::index` | `contact` |
| POST | `/contact` | `ContactController::send` | `contact.send` |
| GET | `/katalog` | `CatalogController::index` | `catalog` |
| GET | `/kategori/(:segment)` | `CatalogController::category/$1` | `category` |
| GET | `/produk/(:segment)` | `ProductController::detail/$1` | `product` |
| GET | `/admin`, `/admin/(:any)` | `PlaceholderController::admin` | `admin.home` |
| GET | `/akun/masuk`, `/akun/daftar`, `/akun/keranjang`, `/akun/(:any)` | `PlaceholderController::account` | `akun.*` |

![php spark routes](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/t01-spark-routes.png)

- `(:segment)` menangkap satu segmen URL tanpa garis miring dan meneruskannya sebagai argumen method. Slug yang tidak ada dijawab 404 lewat `PageNotFoundException`.
- Named route membuat tautan tidak rusak saat URI berubah. View memakai `url_to('product', $slug)`.
- Route group `admin` dan `akun` memakai prefiks URI. Filter autentikasi akan dipasang pada grup ini di praktikum autentikasi. Saat ini keduanya hanya menampilkan "Segera hadir".

## 6. Controller

Controller dibuat tipis: membaca input, memanggil model, mengirim data ke view.

| Controller | Tugas |
|---|---|
| `HomeController` | Beranda (unggulan, terbaru, terlaris, kategori) dan tentang (statistik) |
| `CatalogController` | Pencarian `?q=`, filter `?kategori=`, urut `?sort=`, pagination 8 |
| `ProductController` | Detail produk aktif dan produk terkait |
| `ContactController` | Form kontak: validasi, simpan lewat `ContactMessageModel`, flashdata |
| `PlaceholderController` | Halaman "Segera hadir" |

`BaseController` memuat helper `url`, `form`, dan `shop`. `ProductModel` hanya mengembalikan produk berstatus `active`, sehingga produk nonaktif tidak pernah tampil. `ContactController::send` memakai pola Post-Redirect-Get: bila validasi gagal, `redirect()->back()->withInput()` dan pesan per field dari `Config\Validation`.

## 7. View

- Layout `layouts/main.php` memakai `extend`, `section`, dan `renderSection`.
- Partial: `partials/navbar`, `partials/footer`, `partials/product_card`.
- View Cell `App\Cells\CategoryMenu` mengisi daftar kategori di navbar dan footer. Dipilih agar controller tidak perlu mengirim kategori di setiap halaman. Hasilnya di-cache 300 detik.
- Helper `shop_helper`: `rupiah()`, `menu_active()`, `product_image()`, `asset_url()`.
- Halaman 404 kustom di `errors/html/error_404.php`.
- Aset Bootstrap 5.3, Bootstrap Icons, dan font Plus Jakarta Sans disimpan lokal, tanpa CDN.

## 8. Halaman Hasil

Beranda desktop: carousel, strip keunggulan, kategori, dan tiga daftar produk.
![h01](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/h01-home-desktop.png)

Beranda pada lebar 390 px, satu kolom dan dua kolom kartu produk.
![h02](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/h02-home-mobile.png)

Menu mobile terbuka dengan kolom pencarian di dalamnya.
![h03](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/h03-menu-mobile-terbuka.png)

Halaman Tentang dengan statistik dari database.
![a01](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/a01-about.png)

Halaman Kontak berisi info, form, dan peta placeholder.
![c01](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/c01-contact.png)

Pengiriman form tidak valid menampilkan pesan per field dan mempertahankan isian.
![c02](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/c02-contact-validasi-gagal.png)

Pengiriman berhasil menampilkan pesan sukses setelah redirect.
![c03](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/c03-contact-sukses.png)

Katalog dengan pencarian `?q=bluetooth`.
![k01](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/k01-katalog-cari.png)

Katalog dengan filter olahraga dan urut harga tertinggi.
![k02](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/k02-katalog-filter-sort.png)

Halaman kategori berdasarkan slug `fashion`.
![k03](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/k03-kategori-slug.png)

Detail produk dengan tombol keranjang nonaktif dan tooltip "Tersedia setelah login".
![p01](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/p01-detail-produk.png)

Halaman 404 kustom.
![e01](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/e01-404.png)

## 9. Keamanan

- CSRF aktif global lewat `Config\Filters`. Form memakai `csrf_field()`.
- Honeypot dan throttle dipasang pada `POST /contact`. Honeypot tidak dipasang global agar form pencarian GET tidak ikut disisipi field tersembunyi.
- Throttle kustom (`App\Filters\Throttle`) membatasi 5 permintaan per menit per IP dan menampilkan pesan ramah.
- Semua keluaran memakai `esc()`. Query memakai Query Builder dengan binding.
- Auto routing mati, sehingga `/home/index` menghasilkan 404.
- `.env` tidak masuk git. Debug Toolbar dimatikan secara default.

## 10. Pengujian

PHPUnit memakai `DatabaseTestTrait` dan `FeatureTestTrait` pada database `db_shopease_test`. Hasil: 32 tes, 82 assertion, lulus.

| Kelompok | Yang diuji |
|---|---|
| Routing | Semua route GET 200, slug kategori dan produk tidak ada 404, produk inactive 404, auto routing mati, method salah, tampilan 404 |
| Katalog | Produk inactive tidak tampil, pagination 8, urut harga, pencarian, filter, escape XSS, navbar dari View Cell |
| Kontak | POST valid tersimpan, tidak valid kembali dengan error, tanpa CSRF ditolak, honeypot ditolak, throttle 5 per menit |

![PHPUnit](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-10-ci4-shopease/docs/images/t03-phpunit.png)

Playwright (Chromium) menjalankan alur nyata dan mengambil screenshot setelah database di-reset dan di-seed. Uji responsif memeriksa `scrollWidth` tidak melebihi lebar layar pada 360, 768, 1024, dan 1440 px untuk beranda, tentang, kontak, katalog, kategori, detail, dan 404. Hasil: 19 tes lulus.

## 11. Kendala dan Solusi

| Kendala | Solusi |
|---|---|
| PHP tidak ada dan `sudo` butuh kata sandi | PHP, Composer, dan MariaDB lewat Docker Compose |
| `composer create-project` gagal membuat `vendor/composer` | Membuat folder `shopease` dulu, lalu menjalankan perintah di dalamnya |
| Dokumen PRD tidak tersedia | Kolom diturunkan dari brief. `sold_count` dan `categories.icon` dicatat sebagai tambahan |
| Debug Toolbar menyisipkan markup ke halaman dan screenshot | Dimatikan lewat `app.debugToolbar=false` pada `Config\Filters` |
| Overflow horizontal 8 sampai 12 px pada 360 px | `.section` menimpa padding `.container`. Diganti `padding-block`, kolom `.perk` diberi `min-width: 0`, jarak baris halaman Tentang dikecilkan |
| Pager mengabaikan `?page=` pada tes | Halaman dibaca eksplisit lalu `paginate(8, 'default', $halaman)` |
| Tes throttle gagal di dalam suite | Layanan `throttler` menyimpan cache lama. `Services::resetSingle('throttler')` di `setUp` |
| `assertDontSee` meloloskan XSS | Asersi pada body mentah dengan `assertStringContainsString('&lt;script&gt;')` |
| Pesan 404 bawaan berbahasa Inggris | Pesan tetap berbahasa Indonesia di `error_404.php` |
| Output `DESCRIBE` tidak sejajar pada gambar terminal | Memakai `mariadb --table` |

## 12. Struktur Folder

```
minggu-10-ci4-shopease/
  docker-compose.yml, docker/php/Dockerfile, .env.example
  db/db_shopease.sql, db/init/00-test-db.sql
  docs/images/        screenshot
  e2e/                Playwright
  shopease/           proyek CodeIgniter 4
```

## 13. Repositori

https://github.com/Sakuya133/PBKK/tree/master/minggu-10-ci4-shopease
