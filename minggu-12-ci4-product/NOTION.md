# ShopEase — Product Management (CodeIgniter 4)

| | |
|---|---|
| Nama | Ida Bagus Gde Dimas Sutha Maha |
| NRP | 5025241218 |
| Kelas | Pemrograman Berbasis Kerangka Kerja (PBKK) (C) |
| Framework | CodeIgniter 4.7.7 (PHP 8.3, MariaDB 11) |

## 1. Deskripsi dan Posisi di Roadmap

Minggu ini ShopEase mendapat manajemen produk untuk panel admin: CRUD kategori dan produk, unggah banyak gambar, galeri, inventori, dan dashboard produk. Pekerjaan melanjutkan Minggu 11. Autentikasi, role, `AuthFilter`, dan `auth_logs` tetap dipakai. Folder Minggu 11 disalin ke `minggu-12-ci4-product/` dan folder Minggu 10 dan 11 tidak diubah.

| Minggu | Isi | Status |
|---|---|---|
| 10 | Landing page: routing, controller, view, katalog read-only | Selesai |
| 11 | Autentikasi: registrasi, login, logout, role, filter, dashboard | Selesai |
| **12** | **Product management: kategori, produk, gambar, stok, hak akses per aksi** | **Tugas ini** |
| Berikutnya | Keranjang, checkout, pesanan | Belum |

Struktur tabel, aturan validasi, pesan, flash message, route, dan kolom daftar mengikuti Hands-On Lab (HOL). Bagian yang bukan dari HOL diberi label "tambahan". Penomoran tahap pada bagian 4 mengikuti HOL. Migration `categories` dan `products` dari Minggu 10 dirombak mengikuti HOL, lalu kode katalog publik lama disesuaikan (kolom `id_product`, `id_category`, `status`, dan gambar dari `product_images`).

## 2. Cara Menjalankan dan Akun Uji

```bash
cd minggu-12-ci4-product
cp .env.example .env && cp shopease/env.example shopease/.env   # isi kata sandi
docker compose up -d --build
docker compose exec php composer install
docker compose exec php php spark migrate
docker compose exec php php spark db:seed DatabaseSeeder
docker compose exec php php spark serve --host 0.0.0.0 --port 8082
```

Buka `http://localhost:8082`. Database memakai container sendiri (`product-db`, port host 3310, database `db_shopease`). PHP berjalan di container `product-php`.

Port web yang dipakai adalah **8082**, bukan 8080. Port 8080 di komputer ini sudah dipakai container proyek lain, sehingga Minggu 12 memakai 8082 dan tidak perlu menghentikan container Minggu 10 atau 11. Container Minggu 11 (`auth-php`, `auth-db`) boleh tetap hidup karena port dan nama container berbeda. Jika ingin memakai 8080, hentikan dulu container yang memakainya, lalu ubah port di `docker-compose.yml` dan `baseURL` di `shopease/.env`.

Gambar contoh (`seed-*.jpg` dan thumbnail-nya) ikut di repositori dan dibuat sendiri dengan Pillow oleh `shopease/tools/make_images.py`, bukan dari internet:

```bash
docker compose exec -T php php tools/dump_image_plan.php | python3 shopease/tools/make_images.py
```

Akun uji (khusus development, dibuat oleh `UserSeeder`):

| Role | Email | Password |
|---|---|---|
| Admin | admin@shopease.test | Admin12345 |
| Operator | operator@shopease.test | Operator12345 |
| Customer | customer@shopease.test | Customer12345 |

Menjalankan pengujian:

```bash
docker compose exec php vendor/bin/phpunit            # 197 tes
cd e2e && npm install && npx playwright test         # 38 skenario, membuat screenshot di docs/images
```

## 3. Struktur Berkas Utama

```
shopease/app/
  Controllers/Admin/   ProductController, CategoryController, ProductImageController, InventoryController
  Models/              CategoryModel, ProductModel, ProductImageModel, StockMovementModel
  Libraries/           SlugService, ProductImageService, StockService
  Database/Migrations/ ... CreateCategories, CreateProducts, CreateProductImages,
                       AddProductManagementColumns, CreateStockMovements
  Database/Seeds/      CategorySeeder, ProductSeeder (data HOL), SampleDataSeeder (data contoh), UserSeeder
  Views/admin/         _head, products/{index,create,edit,dashboard,trash}, categories/{index,create,edit}, inventory/{index,show}
shopease/public/uploads/products/   gambar + thumbnail, .htaccess anti-eksekusi
shopease/tests/feature/             ProductHolTest (10 skenario HOL), ProductExtraTest (uji tambahan)
e2e/                                Playwright: skenario, screenshot, bukti terminal
```

## 4. Implementasi Tahap HOL 1 sampai 8

### Tahap 1 — Database dan data awal

```mermaid
erDiagram
    categories ||--o{ products : "fk_product_category RESTRICT"
    products ||--o{ product_images : "fk_image_product CASCADE"
    products ||--o{ stock_movements : "fk_movement_product CASCADE"
    users ||--o{ stock_movements : "fk_movement_user SET NULL"
    categories {
        int id_category PK
        varchar name
        varchar slug UK
        text description
        datetime created_at
        datetime updated_at
    }
    products {
        int id_product PK
        int id_category FK
        varchar name
        varchar slug UK
        text description
        decimal price
        int stock
        enum status
        datetime deleted_at
    }
    product_images {
        int id_image PK
        int id_product FK
        varchar image
        tinyint is_primary
        int sort_order
    }
    stock_movements {
        int id_movement PK
        int id_product FK
        enum type
        int qty
        int stock_before
        int stock_after
        varchar reason
        int id_user FK
    }
```

Tiga tabel HOL dibuat persis seperti modul: `categories`, `products` (kolom, tipe, default, `ENUM('tersedia','tidak_tersedia')`, foreign key `fk_product_category` ON UPDATE CASCADE ON DELETE RESTRICT), dan `product_images` (`fk_image_product` ON UPDATE CASCADE ON DELETE CASCADE). Kolom dan tabel di luar HOL ditaruh di migration terpisah (`AddProductManagementColumns`, `CreateStockMovements`) supaya migration HOL tetap murni.

![Struktur tabel](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/t02-describe-tabel.png)

Data awal HOL ditulis persis: tiga kategori (Fashion, Elektronik, Olahraga) oleh `CategorySeeder` dan dua produk (Sepatu Sneakers, Headphone Bluetooth) oleh `ProductSeeder`. Data contoh milik saya dipisah di `SampleDataSeeder`: dua kategori tambahan (Rumah & Dapur, Aksesoris), 20 produk, 1 sampai 3 gambar per produk, stok awal sebagai mutasi `in`. Total 5 kategori dan 22 produk, termasuk produk dengan stok 0 (Blender Portabel, Jaket Bomber Hijau, Topi Baseball Polos), stok 1 sampai 5 (Smartwatch, Lampu Meja, Dumbbell, Bola Futsal), dan status `tidak_tersedia` (Jaket, Topi, Gelang).

![Isi product_images](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/t04-isi-product-images.png)

Foreign key `RESTRICT` menolak penghapusan kategori yang masih dipakai produk, juga langsung di level database:

![Error 1451](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/t03-fk-restrict.png)

### Tahap 2 — Model

`CategoryModel`, `ProductModel`, dan `ProductImageModel` memakai primary key `id_category`, `id_product`, `id_image`, `returnType` array, dan `allowedFields` sesuai HOL. `ProductModel` ditambah `useSoftDeletes` (tambahan B) dan method query katalog dan admin.

### Tahap 3 — Controller

`Admin\ProductController` memiliki `__construct` (tiga model), `index`, `create`, `store`, `edit`, `update`, `delete`, dan `saveImages` (private) seperti HOL. `index` memakai `select products.*, categories.name AS category_name`, join ke `categories`, dan `orderBy id_product DESC`. `Admin\CategoryController` memiliki `index`, `create`, `store`, `edit`, `update`, `delete`. Aturan validasi dan pesan flash sama dengan HOL (lihat bagian 5 dan 9 untuk bagian yang saya perkuat).

### Tahap 4 — Route

Route HOL berada di grup `admin` dengan filter `auth:admin,operator`. Sesuai catatan HOL tentang izin per aksi, aksi yang hanya boleh dilakukan admin dipisah ke grup kedua `auth:admin` di `Routes.php`. Pemisahan dilakukan di route, bukan hanya dengan menyembunyikan tombol.

![php spark routes](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/t01-spark-routes.png)

### Tahap 5 — View

View memakai layout panel admin ShopEase dari Minggu 11 (tema hijau tua dan coral): `admin/products/{index,create,edit}.php` dan `admin/categories/{index,create,edit}.php`. Kolom daftar produk: No., Nama Produk, Kategori, Harga (Rp), Stok, Status (badge Tersedia/Tidak Tersedia), Aksi (Edit, Hapus via form POST dengan CSRF dan konfirmasi "Hapus produk ini?"). Baris kosong menampilkan "Belum ada data produk.".

![Daftar produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p01-daftar-produk.png)

### Tahap 6 — Form tambah dan edit produk

Form tambah berisi Nama Produk, Kategori (opsi "Pilih Kategori"), Deskripsi, Harga (`min=0 step=0.01`), Stok (`min=0`, default 0), Status Produk, dan Gambar Produk `images[]` (`accept image/jpeg,image/png,image/webp`, `multiple`) dengan teks "Format JPG, PNG, WEBP. Maksimal 2 MB per gambar.", tombol "Simpan Produk" dan "Kembali". Form edit memakai tombol "Update Produk" dan menampilkan gambar yang sudah tersimpan.

![Form tambah produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p02-form-tambah-produk.png)

![Form edit produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p05-form-edit-produk.png)

### Tahap 7 — Kategori

Form kategori memakai tombol "Simpan Kategori". Daftar kategori menampilkan jumlah produk per kategori.

![Daftar kategori](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/k01-daftar-kategori.png)

![Form tambah kategori](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/k02-form-tambah-kategori.png)

### Tahap 8 — Pengujian

Sepuluh skenario HOL ada di `ProductHolTest` dan dijalankan juga lewat browser. Hasil lengkap di bagian 10.

## 5. Kode HOL → Penerapan

| Kode HOL | Penerapan di proyek | Alasan perubahan |
|---|---|---|
| `id_category` `required\|is_natural_no_zero` | Ditambah `is_not_unique[categories.id_category]` | Nilai 9999 lolos aturan HOL lalu ditolak foreign key dengan error SQL. Sekarang ditolak lebih awal dengan pesan "Kategori yang dipilih tidak ditemukan." |
| `price` `required\|decimal` | Ditambah `greater_than_equal_to[0]` dan batas atas | `decimal` menerima `-5`. Harga negatif tidak boleh |
| `stock` `required\|is_natural` | Sama, ditambah batas atas 2 miliar | Mencegah overflow `INT` |
| Tanpa aturan status | `required\|in_list[tersedia,tidak_tersedia]` | Nilai di luar ENUM bisa tersimpan sebagai string kosong pada mode SQL longgar |
| Pesan galat bawaan | Pesan Indonesia per field | Mudah dibaca. Tampil di bawah field dan dalam ringkasan di atas form |
| `redirect()->back()->withInput()->with('errors', ...)` | Sama persis | Input lama dipertahankan |
| `saveImages` mengabaikan berkas yang gagal | Pemeriksaan semua berkas lebih dulu. Satu berkas gagal membatalkan seluruh simpan dan pesan ditampilkan | Menyimpan produk "setengah jadi" tanpa sepengetahuan pengguna adalah kegagalan diam-diam |
| `store`/`update` lalu `saveImages` | Semua dalam satu transaksi. Gagal berarti rollback dan berkas yang sudah dipindah dihapus | Tidak ada produk tanpa gambar atau gambar yatim |
| `getClientMimeType()` | MIME dibaca dari isi berkas (`finfo`), ekstensi final dari MIME, nama acak | MIME kiriman peramban bisa dipalsukan |
| Slug `slug-time()` bila bentrok | `nama`, bentrok jadi `nama-2`, `nama-3` (`SlugService`) | Lihat penjelasan di bawah |
| `delete` menghapus berkas lalu produk | Produk di-soft delete. Berkas dihapus saat Hapus Permanen | Lihat tambahan B. Hasil akhirnya sama: produk hilang dari daftar, berkas fisik dihapus saat dihapus permanen |
| `delete` kategori ditolak bila produk > 0 | Sama, dihitung juga produk di tong sampah | Foreign key `RESTRICT` tetap menghitung baris yang di-soft delete |
| `edit`/`update` tidak ada → `PageNotFoundException` | Sama | Halaman 404 |
| Route tanpa pemisahan izin | Dua grup: `auth:admin,operator` dan `auth:admin` | Kebijakan hak akses (bagian 8) |
| Flash "Produk berhasil ..." | Sama persis | Tidak diubah |

**Mengapa slug `nama-2`, bukan `nama-<time()>`.** Akhiran `time()` membuat dua produk yang dibuat pada detik yang sama bertabrakan lagi, hasilnya tidak bisa ditebak, dan URL menjadi panjang. Akhiran angka berurutan stabil, singkat, dan diperiksa ke database (termasuk baris di tong sampah, karena kolom `slug` UNIQUE juga menghitungnya).

## 6. Tugas Pengembangan HOL

### 6.1 Product Search

Daftar produk punya pencarian nama, filter kategori, filter status, filter stok (rendah 1 sampai 5, habis 0), dan pagination 10 per halaman. Filter terbawa di tautan halaman.

Wildcard LIKE (`%`, `_`) dari kata kunci di-escape oleh `ProductModel::escapeLike()`. Query Builder CI 4.7 hanya menambahkan `ESCAPE '!'` dan tidak meng-escape isi kata kunci, sehingga pencarian `%` tadinya mengembalikan semua produk. Kasus ini ditangkap oleh tes dan diperbaiki, juga pada pencarian katalog publik. Nilai disisipkan lewat binding, sehingga payload SQL injection (`' OR '1'='1`) hanya dianggap teks.

![Pencarian](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p01-daftar-produk.png)

### 6.2 Product Image Gallery

Banyak gambar per produk (maksimal 5 per pengiriman dan 10 per produk), gambar utama, hapus gambar tertentu, dan pratinjau sebelum unggah (JavaScript `URL.createObjectURL`, ukuran dan nama berkas tampil, peringatan jika lebih dari 2 MB).

![Pratinjau sebelum unggah](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/g01-pratinjau-gambar.png)

![Galeri produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/g02-galeri-produk.png)

![Ganti gambar utama dan urutan](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/g03-gambar-utama-dan-urutan.png)

![Hapus gambar utama](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/g04-hapus-gambar-utama.png)

Aturan gambar utama: gambar pertama produk baru otomatis `is_primary = 1`. "Jadikan utama" mereset gambar lain dalam transaksi. Jika gambar utama dihapus, gambar berikutnya menjadi utama. Selalu tepat satu gambar utama selama produk punya gambar.

### 6.3 Inventory Management

Halaman inventori menampilkan produk stok habis (0) dan stok rendah (1 sampai 5). Stok diubah lewat form mutasi (tambahan A). Badge "Habis" dan "Stok N" tampil di daftar produk.

![Inventori](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/i01-inventori.png)

![Mutasi masuk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/i02-mutasi-masuk.png)

### 6.4 Dashboard Product

Jumlah produk, jumlah kategori, produk tersedia, produk tidak tersedia, ditambah stok rendah, stok habis, nilai stok, jumlah di tong sampah, grafik produk per kategori, dan daftar produk yang perlu perhatian. Ringkasan singkat juga tampil di dashboard admin dan operator.

![Dashboard produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/d01-dashboard-produk.png)

## 7. Pengembangan Tambahan (A sampai F)

Semua bagian ini tambahan di luar HOL.

### A. Mutasi stok

Tabel `stock_movements` (`id_movement`, `id_product`, `type` in/out/adjustment, `qty`, `stock_before`, `stock_after`, `reason`, `id_user`, `created_at`). Halaman inventori per produk berisi form (jenis, jumlah, alasan wajib) dan riwayat dengan filter jenis dan tanggal. Stok awal produk baru tercatat sebagai `in` dengan alasan "Stok awal". Perubahan stok lewat form edit produk tercatat otomatis sebagai `adjustment` dengan alasan "Edit produk".

![Riwayat dengan filter](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/i04-riwayat-filter.png)

![Adjustment dari edit produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/i05-adjustment-dari-edit.png)

![Isi stock_movements](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/t05-stock-movements.png)

**Mengapa stok lewat mutasi, bukan sekadar `UPDATE products SET stock`.** Angka stok yang ditimpa tidak menjawab "kenapa stok ini 3?" atau "siapa yang mengubahnya?". Dengan mutasi, setiap perubahan punya jenis, jumlah, nilai sebelum dan sesudah, alasan, pelaku, dan waktu, sehingga selisih stok bisa ditelusuri. Kolom `products.stock` tetap ada sebagai angka saat ini (sesuai HOL) supaya daftar cepat dibaca.

**Mengapa `SELECT ... FOR UPDATE`.** Dua operator yang mengurangi stok bersamaan membaca angka yang sama, lalu menimpa satu sama lain (lost update). Pada `StockService::apply()`, baris produk dikunci di dalam transaksi, stok dibaca, dihitung, ditulis, dan baru dilepas saat commit. Stok tidak boleh negatif: permintaan `out` yang melebihi stok ditolak dan tidak ada mutasi yang tercatat.

![Stok keluar melebihi stok](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/i03-stok-keluar-ditolak.png)

### B. Soft delete produk

Kolom `products.deleted_at`. "Hapus" memindahkan produk ke Tong Sampah (khusus admin) dan menghilangkannya dari daftar dan katalog. Dari sana admin bisa Pulihkan atau Hapus Permanen (menghapus baris, galeri, dan berkas fisik gambar beserta thumbnail). Slug tetap unik terhadap produk di tong sampah, jadi memulihkan produk tidak menabrak `UNIQUE`.

**Mengapa soft delete.** Produk yang sudah pernah masuk keranjang atau pesanan (foreign key `RESTRICT` dari `cart_items` dan `order_items`) tidak boleh hilang begitu saja, dan salah klik "Hapus" bisa dipulihkan. Hapus permanen tetap tersedia untuk data yang memang harus hilang.

![Tong sampah](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/x02-tong-sampah.png)

### C. Pemrosesan gambar

Library Image CI4 (GD): gambar dibaca ulang lalu ditulis ulang (re-encode), dikecilkan maksimal 1600 px, dan dibuat thumbnail persegi 400 px berawalan `thumb_`. Daftar admin dan kartu katalog memakai thumbnail.

**Mengapa EXIF dibuang.** Foto dari ponsel menyimpan koordinat GPS, tipe perangkat, dan waktu pengambilan. Berkas asli yang disajikan apa adanya akan membocorkan lokasi penjual. Re-encode dengan GD menulis ulang hanya piksel, sehingga metadata hilang. Orientasi foto JPEG dibetulkan lebih dulu (`reorient`) supaya gambar tidak terputar.

### D. Urutan galeri

Kolom `sort_order` dan tombol naik/turun (aksi POST dengan CSRF) pada halaman edit.

### E. Ekspor CSV

Tombol "Ekspor CSV" mengunduh produk sesuai filter yang sedang aktif. Sel yang diawali `=`, `+`, `-`, `@`, tab, atau CR diberi awalan `'` supaya spreadsheet tidak mengeksekusinya sebagai rumus (CSV injection).

![Isi CSV](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/x01-isi-csv.png)

### F. Katalog publik membaca struktur baru

Produk `tidak_tersedia` atau yang sudah di-soft delete tidak tampil dan halaman detailnya 404. Detail produk menampilkan galeri (klik miniatur mengganti gambar). Label "Stok terbatas" muncul bila stok 5 atau kurang, dan "Habis" bila 0 dengan tombol keranjang dinonaktifkan.

![Katalog](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/c01-katalog.png)

![Detail dengan galeri](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/c02-detail-galeri.png)

![Stok habis](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/c03-detail-stok-habis.png)

![Tampilan seluler 390 px](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/c04-detail-seluler.png)

## 8. Hak Akses per Aksi

| Aksi | Tamu | Customer | Operator | Admin |
|---|---|---|---|---|
| Lihat katalog publik | Ya | Ya | Ya | Ya |
| Lihat daftar produk, dashboard produk, kategori, inventori | Tidak | Tidak | Ya | Ya |
| Tambah dan edit produk, kelola galeri, ekspor CSV | Tidak | Tidak | Ya | Ya |
| Mutasi stok | Tidak | Tidak | Ya | Ya |
| Hapus produk (ke tong sampah) | Tidak | Tidak | Tidak | Ya |
| Tong sampah: pulihkan dan hapus permanen | Tidak | Tidak | Tidak | Ya |
| Tambah, edit, hapus kategori | Tidak | Tidak | Tidak | Ya |
| Pengguna dan log autentikasi (Minggu 11) | Tidak | Tidak | Tidak | Ya |

Operator tidak melihat tombol Hapus, tetapi itu bukan pengamannya: permintaan POST langsung ke `admin/products/delete/1` oleh operator ditolak di route (`auth:admin`), dan ada tes yang membuktikannya. Tamu diarahkan ke halaman login, role yang salah diarahkan ke beranda dengan pesan "Kamu tidak punya akses ke halaman itu.".

![Customer ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/h01-customer-ditolak.png)

![Operator: daftar produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/h02-operator-daftar-produk.png)

![Operator hanya melihat kategori](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/h03a-operator-kategori-lihat.png)

![Operator tidak boleh mengubah kategori](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/h03-operator-ubah-kategori-ditolak.png)

## 9. Catatan Teknis dan Keamanan

| Catatan Teknis HOL | Penerapan |
|---|---|
| Validasi `id_category` ada | `is_not_unique[categories.id_category]` dan foreign key sebagai lapis kedua |
| Kelola gambar utama dan hapus berkas fisik saat gambar dihapus | `ProductImageController`: promosi gambar berikutnya, `ProductImageService::remove()` menghapus berkas dan thumbnail |
| Transaksi database saat simpan produk dan gambar | `transBegin/transCommit/transRollback`. Berkas yang sudah ditulis dihapus bila rollback |
| Periksa MIME, ekstensi, ukuran, jumlah file | MIME dari isi (`finfo` dan `getimagesize`), ekstensi klien harus jpg/jpeg/png/webp, 2 MB, 5 per pengiriman dan 10 per produk, resolusi maksimal 40 juta piksel |
| Nama file acak dan direktori upload tanpa eksekusi skrip | Nama `time_hex.ext` dari `random_bytes`, ekstensi dari MIME. `.htaccess` menolak skrip di `uploads/products/` |
| CSRF dan validasi server-side | Filter global `csrf`. Semua aksi ubah data memakai POST. Validasi dilakukan di controller, bukan atribut HTML |
| Otorisasi per aksi | Dua grup route dengan filter `auth:admin,operator` dan `auth:admin` |
| HTTPS dan deployment aman | Lihat "Catatan production" di bawah |

| Ancaman | Mitigasi |
|---|---|
| Unggah `shell.php` atau `shell.png` berisi PHP | Ekstensi klien dibatasi, isi berkas dicek (bukan gambar → ditolak), berkas ditulis ulang oleh GD, ekstensi final dari MIME, `.htaccess` anti-eksekusi |
| Berkas raksasa atau "decompression bomb" | Batas 2 MB, batas piksel 40 juta, batas jumlah berkas |
| Kebocoran lokasi lewat EXIF | Re-encode membuang metadata |
| Path traversal lewat nama berkas | Nama berkas dibuat server, nama asli klien tidak dipakai. `basename()` saat menghapus |
| CSRF pada hapus dan ubah | Token pada setiap form POST, tidak ada aksi ubah lewat GET |
| IDOR gambar produk lain | Gambar harus milik produk di URL, jika tidak 404 |
| SQL injection lewat pencarian | Query Builder dengan binding, wildcard di-escape |
| XSS lewat nama produk | `esc()` pada semua keluaran |
| CSV injection | Awalan `'` pada sel berbahaya |
| Operator menghapus produk atau mengubah kategori | Route `auth:admin`, bukan hanya tombol disembunyikan |
| Stok negatif atau balapan dua operator | `SELECT ... FOR UPDATE` dan pemeriksaan stok dalam transaksi |

**Catatan production.**

- Layani hanya lewat HTTPS dan alihkan HTTP ke HTTPS. Aktifkan `Secure` dan `HttpOnly` pada cookie sesi dan CSRF, dan header HSTS.
- Setel `CI_ENVIRONMENT=production`, matikan debug toolbar, dan arahkan document root ke `public/`.
- Folder `writable/` tidak boleh dapat diakses dari web. Folder `public/uploads/products/` hanya boleh menyajikan gambar. Pada Nginx, `.htaccess` tidak dibaca, jadi tambahkan: `location ^~ /uploads/ { location ~ \.(php|phtml|phar)$ { return 403; } }`.
- Sesuaikan `upload_max_filesize` dan `post_max_size` (minimal 5 × 2 MB = 10 MB plus ruang untuk field lain).
- `php spark serve` mengabaikan `.htaccess`. Karena itu pertahanan utama tidak bergantung padanya: ekstensi berkas ditentukan dari MIME dan isinya ditulis ulang oleh GD.
- Cadangkan database dan folder `uploads/`. Gambar tidak ada di Git kecuali gambar contoh.

## 10. Pengujian

### 10.1 Sepuluh skenario HOL

Nomor dan nama sama dengan HOL. Dijalankan lewat PHPUnit (`ProductHolTest`) dan lewat browser (Playwright).

| No | Skenario | Diharapkan | Hasil | Bukti |
|---|---|---|---|---|
| 1 | Tambah kategori | Data tersimpan | Lulus. Flash "Kategori berhasil ditambahkan." | Gambar k03 |
| 2 | Tambah produk | Data tersimpan | Lulus. Flash "Produk berhasil ditambahkan." | Gambar p04 |
| 3 | Produk tanpa kategori | Ditolak | Lulus. "Kategori wajib dipilih." dan input lama tetap | Gambar p03 |
| 4 | Edit produk | Data berubah | Lulus. Nama dan harga berubah | Gambar p06 |
| 5 | Hapus produk | Data terhapus | Lulus. Hilang dari daftar (soft delete) | Gambar p07 |
| 6 | Upload gambar | File tersimpan | Lulus. Berkas dan thumbnail ada di disk, nama acak, gambar pertama menjadi utama | Gambar g02 |
| 7 | Tambah produk dengan stok 0 | Data tersimpan | Lulus. Badge "Habis" | Gambar p09 |
| 8 | Hapus kategori yang masih digunakan | Ditolak | Lulus. "Kategori masih memiliki produk." | Gambar k04 |
| 9 | Customer membuka halaman Admin | Akses ditolak | Lulus. Dialihkan ke beranda dengan pesan akses | Gambar h01 |
| 10 | Operator membuka halaman produk | Akses diizinkan | Lulus. Daftar tampil tanpa tombol Hapus | Gambar h02 |

Skenario 1 (k03)

![k03](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/k03-kategori-tersimpan.png)

Skenario 2 (p04)

![p04](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p04-produk-tersimpan.png)

Skenario 3 (p03)

![p03](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p03-produk-tanpa-kategori-ditolak.png)

Skenario 4 (p06)

![p06](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p06-produk-diperbarui.png)

Skenario 5 (p07)

![p07](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p07-produk-dihapus.png)

Skenario 6 (g02)

![g02](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/g02-galeri-produk.png)

Skenario 7 (p09)

![p09](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p09-produk-stok-nol.png)

Skenario 8 (k04)

![k04](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/k04-hapus-kategori-ditolak.png)

Skenario 9 (h01)

![h01](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/h01-customer-ditolak.png)

Skenario 10 (h02)

![h02](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/h02-operator-daftar-produk.png)

Skenario 5 memakai soft delete: baris tetap ada dengan `deleted_at` terisi dan berkas gambar dihapus saat Hapus Permanen. Skenario 6 juga diverifikasi lewat database:

![Isi product_images](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/t04-isi-product-images.png)

Unggahan tidak valid ditolak seluruhnya (tidak ada produk setengah jadi):

![Unggahan ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/p08-unggahan-ditolak.png)

### 10.2 Uji tambahan (PHPUnit)

`ProductExtraTest` berisi uji berikut (semuanya lulus):

| Uji | Yang dibuktikan |
|---|---|
| Operator POST aksi khusus admin (hapus produk, tong sampah, kategori) | Ditolak di route, data tidak berubah |
| Tamu dan customer di semua route admin (17 route) | Tamu ke login, customer ke beranda |
| `id_category` palsu | Ditolak dengan pesan, tidak ada produk tersimpan |
| Status di luar enum, harga negatif, stok negatif, nama pendek | Ditolak per field |
| Berkas teks berekstensi `.png` | Ditolak, tidak ada produk dan tidak ada berkas tersisa |
| Berkas `.php` dengan MIME `image/png` | Ditolak karena ekstensi |
| Berkas lebih dari 2 MB | Ditolak, tidak ada baris produk dan tidak ada berkas tersisa |
| Enam berkas sekaligus | Ditolak (maksimal 5) |
| PNG rusak di tengah berkas kedua | Seluruh transaksi di-rollback dan berkas pertama dihapus kembali |
| Gambar 2400 px dengan noise | Dikecilkan 1600 px, thumbnail 400 × 400, tanpa metadata EXIF |
| Gambar utama dihapus | Gambar berikutnya menjadi utama, berkas fisik hilang, tepat satu utama |
| Urutan galeri naik dan turun | `sort_order` bertukar, batas atas ditolak |
| Hapus gambar lewat id produk lain | 404 |
| Mutasi `out` melebihi stok | Ditolak, stok dan riwayat tidak berubah |
| Mutasi tanpa alasan, jumlah 0, negatif, `abc`, `1.5` | Ditolak |
| Perubahan stok lewat edit produk | Tercatat `adjustment` dengan alasan "Edit produk" |
| Soft delete, pulihkan, hapus permanen | Berkas dan thumbnail terhapus saat permanen |
| Slug sama | `nama`, `nama-2`, `nama-3` |
| Slug terhadap produk di tong sampah | Tetap unik, pulihkan tidak menabrak UNIQUE |
| Pencarian `%`, `_`, `' OR '1'='1`, `'; DROP TABLE products; --` | Aman, tabel utuh, tidak ada hasil |
| Ekspor CSV | Awalan `'` pada `=`, `+`, `-`, `@`. Mengikuti filter |
| Produk `tidak_tersedia` dan terhapus di katalog | 404 dan tidak tampil di daftar |
| Galeri, "Stok terbatas", "Habis", tombol keranjang nonaktif, thumbnail | Tampil sesuai |

![PHPUnit](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-12-ci4-product/docs/images/t06-phpunit.png)

Ringkasan: 197 tes dan 660 assertion lulus (sepuluh skenario HOL, uji tambahan, dan uji Minggu 10 dan 11 yang disesuaikan dengan struktur baru). Playwright: 38 skenario lulus dari database yang di-reset dan di-seed.

### 10.3 Verifikasi dari kondisi bersih

Container dan volume DB dihapus (`docker compose down -v`), dibuat ulang, lalu `migrate`, `db:seed`, dan `spark serve`. Seluruh skenario Playwright dijalankan, lalu `writable/logs` diperiksa: tidak ada baris `ERROR`, `CRITICAL`, atau `WARNING`. PHPUnit menulis ke database terpisah (`db_shopease_test`) dan tidak menulis log.

## 11. Checklist Keberhasilan HOL

- [x] Tabel `categories`, `products`, `product_images` dibuat sesuai HOL dengan foreign key
- [x] Data awal kategori dan produk sesuai HOL ditambah data contoh (5 kategori, 22 produk)
- [x] `CategoryModel`, `ProductModel`, `ProductImageModel` dengan `allowedFields` sesuai HOL
- [x] `ProductController` dan `CategoryController` lengkap (CRUD, validasi, flash message)
- [x] Route grup `admin` dengan filter `auth:admin,operator` dan pemisahan izin per aksi
- [x] View daftar, tambah, dan edit produk dan kategori memakai layout panel admin
- [x] Upload banyak gambar dengan pemeriksaan MIME, ukuran, jumlah, dan nama acak
- [x] Kategori yang masih dipakai tidak bisa dihapus
- [x] Sepuluh skenario pengujian HOL lulus
- [x] Tugas pengembangan 1 sampai 4 dikerjakan (search, galeri, inventori, dashboard)
- [x] Catatan teknis dan keamanan dipetakan dan didokumentasikan

## 12. Kendala dan Solusi

| Kendala | Solusi |
|---|---|
| Port 8080 sudah dipakai container proyek lain, sehingga Minggu 12 tidak bisa memakainya | Port web Minggu 12 diubah ke 8082 dan DB ke 3310. Container proyek lain tidak dihentikan |
| Pencarian `%` di daftar produk mengembalikan semua produk, padahal dugaan awal Query Builder meng-escape wildcard | Ditemukan oleh tes. CI 4.7 hanya menambahkan `ESCAPE '!'`. Ditambahkan `ProductModel::escapeLike()` dan dipakai juga di pencarian katalog |
| `spark routes` menampilkan `show/$1/$1` | Route berbentuk `[Controller::class, 'method']` sudah menambahkan parameter otomatis, jadi `/$1` manual dihapus |
| Route `move/(up\|down)` tampil dengan filter `<unknown>` | Karakter `\|` di pola route mengganggu pembacaan filter. Diganti `(:segment)` dan arah divalidasi di controller |
| Uji unggah dengan `FeatureTestTrait` gagal: berkas tidak terbaca | CI 4.7 membaca berkas dari service `superglobals`, bukan `$_FILES`. Helper uji mengisi keduanya. Karena `is_uploaded_file()` false pada tes, `ProductImageService` menerima berkas uji hanya bila `ENVIRONMENT === 'testing'` |
| Resize WEBP dan baca EXIF gagal di container | Dockerfile ditambah `libwebp-dev`, `--with-webp`, dan ekstensi `exif` |
| Nama helper `tgl_id` bentrok dengan helper Minggu 11 (tanda tangan berbeda) | Versi baru dihapus dan helper yang sudah ada dipakai (`tgl_id($x, true)`) |
| `spark serve` mengabaikan `.htaccess` | Pertahanan tidak bergantung padanya: ekstensi dari MIME, berkas ditulis ulang oleh GD. `.htaccess` dan contoh Nginx didokumentasikan untuk production |
| Screenshot halaman penuh setelah redirect ke `#galeri` menampilkan header di tengah halaman | Helper screenshot mengatur scroll ke atas secara instan sebelum mengambil gambar |
| Screenshot katalog sempat memuat produk sisa tes lain | Database di-reset sebelum langkah katalog dan bukti database diambil lebih dulu |
| Teks modul (PDF) tidak ada di repositori, sehingga `docs/modul/` tidak disertakan | Spesifikasi HOL dari pesan tugas dipakai sebagai acuan |

## 13. Repositori

https://github.com/Sakuya133/PBKK/tree/master/minggu-12-ci4-product
