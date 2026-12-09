# PBKK Minggu 9: CodeIgniter 3

| | |
|---|---|
| Nama | Ida Bagus Gde Dimas Sutha Maha |
| NRP | 5025241218 |
| Kelas | PBKK <ISI_KELAS> |
| Framework | CodeIgniter 3.1.13 (PHP 8.1, MariaDB 11) |

Tiga aplikasi CodeIgniter 3 dalam satu repositori. Ketiganya berjalan di satu container web dan dapat dibuka tanpa `index.php`.

| Proyek | Soal | Isi | Peran |
|---|---|---|---|
| `biodata` | Latihan 1 | Situs portofolio publik, panel admin, CRUD mahasiswa dengan upload foto, login | admin, operator |
| `siakad` | Latihan 2, soal 1 | Sistem informasi akademik: master data, KRS, nilai, KHS, transkrip | admin, dosen, mahasiswa |
| `toko` | Latihan 2, soal 2 | Toko komponen elektronik "Kios Komponen": katalog, keranjang, checkout, pesanan, laporan | admin, pelanggan |

## 1. Penyesuaian Environment

Materi memakai XAMPP. Tugas ini memakai Docker agar lingkungan sama di komputer mana pun dan tidak mengubah sistem host.

| Pada Materi | Dipakai | Alasan |
|---|---|---|
| XAMPP (Apache + PHP) | Image `php:8.1-apache` dengan ekstensi mysqli, pdo_mysql, gd | Versi PHP tetap dan dapat dibuat ulang dari `Dockerfile` |
| MySQL XAMPP | `mariadb:11` | Kompatibel dengan MySQL untuk Query Builder CI3 |
| phpMyAdmin XAMPP | Container `phpmyadmin` | Tetap dapat melihat tabel lewat peramban |
| Folder `htdocs` | Folder `apps/` di-mount ke `/var/www/html` | Kode diedit langsung di host |
| Impor SQL manual | `db/*.sql` dijalankan otomatis saat database pertama dibuat | Tidak ada langkah manual |
| `mod_rewrite` aktif manual | `a2enmod rewrite` dan `AllowOverride All` | `.htaccess` dapat menghilangkan `index.php` |
| Password DB di `config/database.php` | Dibaca dari `.env` lewat variabel lingkungan | Password tidak masuk repositori |

### Cara menjalankan

Prasyarat: Docker dan Docker Compose.

```bash
cd minggu-09-codeigniter3
cp .env.example .env        # ubah password bila perlu
docker compose up -d --build
```

| Layanan | Alamat |
|---|---|
| biodata | http://localhost:8090/biodata |
| siakad | http://localhost:8090/siakad |
| toko | http://localhost:8090/toko |
| phpMyAdmin | http://localhost:8091 |
| MariaDB (dari host) | `localhost:3307` |

Mengembalikan data awal: `docker compose down -v && docker compose up -d`.

Menjalankan tes dan membuat ulang screenshot:

```bash
cd tests/e2e
npm install
npx playwright install chromium
npx playwright test
```

Sebelum tes, database di-reset dari `db/*.sql`. Screenshot disimpan di `docs/images/`.

### Akun uji

| Aplikasi | Username | Password | Role |
|---|---|---|---|
| biodata | `admin` | `Admin#2026` | admin |
| biodata | `operator` | `Operator#2026` | operator |
| siakad | `admin` | `Siakad#2026` | admin |
| siakad | `dosen1` sampai `dosen4` | `Siakad#2026` | dosen |
| siakad | `5025241218` (Ida, dosen wali `dosen1`) | `Siakad#2026` | mahasiswa |
| siakad | `5025241001`, `5025241002`, `5025241003`, `5025241004`, `5025241005` | `Siakad#2026` | mahasiswa |
| toko | `admin@kios.test` | `Admin#2026` | admin |
| toko | `rina@kios.test`, `agus@kios.test` | `Toko#2026` | pelanggan |

Password hanya untuk pengembangan dan disimpan sebagai hash bcrypt di database.

## 2. Konsep MVC di CodeIgniter 3

CodeIgniter 3 memisahkan kode menjadi tiga bagian. Model mengurus data, view mengurus tampilan, controller menghubungkan keduanya.

```mermaid
flowchart LR
    U[URL di peramban] --> H[.htaccess<br/>hapus index.php]
    H --> I[index.php<br/>front controller]
    I --> R[config/routes.php]
    R --> C[Controller]
    C --> M[Model<br/>Query Builder]
    M --> DB[(MariaDB)]
    M --> C
    C --> V[View<br/>dalam layout]
    V --> B[HTML ke peramban]
```

Struktur yang dipakai pada ketiga aplikasi:

| Bagian | Lokasi | Tugas |
|---|---|---|
| Routes | `application/config/routes.php` | Memetakan URL bersih ke controller dan method |
| `MY_Controller` | `application/core/` | Memeriksa login dan role, merender layout, menampilkan 403 |
| Controller | `application/controllers/` | Tipis: validasi input, memanggil model, memilih view |
| Model | `application/models/` | Seluruh query lewat Query Builder |
| View | `application/views/` | HTML dengan layout dan partial yang dipakai ulang |

Contoh `MY_Controller`. Controller turunan hanya mendeklarasikan aturan akses:

```php
class MY_Controller extends CI_Controller
{
    protected $wajib_login  = FALSE;
    protected $role_default = array();   // role yang boleh masuk
    protected $role_aksi    = array();   // aturan per method

    private function _gerbang()
    {
        if (!$this->user) {
            $this->session->set_flashdata('err', 'Silakan login terlebih dahulu.');
            redirect('login');
        }
        $aksi = $this->router->fetch_method();
        $role = isset($this->role_aksi[$aksi]) ? $this->role_aksi[$aksi] : $this->role_default;
        if ($role && !in_array($this->user['role'], $role, TRUE)) {
            $this->tolak();               // halaman 403 khusus
        }
    }
}
```

## 3. Latihan 1: biodata

### 3.1 Instalasi, konfigurasi, dan halaman Welcome

CodeIgniter 3.1.13 diunduh dari rilis resmi lalu disalin ke `apps/biodata`. Pengaturan penting di `config/config.php`:

```php
$config['base_url']   = (isset($_SERVER['APP_ORIGIN']) ? $_SERVER['APP_ORIGIN'] : 'http://localhost:8090') . '/biodata/';
$config['index_page'] = '';
$config['csrf_protection'] = TRUE;
$config['sess_save_path']  = APPPATH . 'cache/sessions';
```

`.htaccess` mengarahkan semua URL ke `index.php`:

```apache
RewriteEngine On
RewriteBase /biodata/
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php/$1 [L]
```

Controller `Welcome` menampilkan halaman beranda kustom. Data profil dibaca dari `config/profil.php`.

![Halaman Welcome](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b01-welcome.png)

### 3.2 Router dan controller

```php
$route['default_controller'] = 'welcome';
$route['tentang']      = 'halaman/tentang';
$route['kontak']       = 'halaman/kontak';
$route['minat/(:any)'] = 'halaman/minat/$1';   // route dengan parameter
```

![Halaman tentang](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b02-tentang.png)

![Halaman kontak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b03-kontak.png)

Route `minat/(:any)` meneruskan segmen URL sebagai argumen method `Halaman::minat($slug)`. Slug yang tidak dikenal menghasilkan 404.

![Route dengan parameter](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b04-route-param.png)

### 3.3 Bootstrap 5 untuk halaman publik

Halaman publik memakai Bootstrap 5.3.3 yang disimpan lokal di `assets/bs5`, dengan tema gelap dan aksen hijau terminal (`assets/css/public.css`). Header dan footer ada di `layouts/public.php` dan dipakai oleh semua halaman publik. Gambar b01 sampai b04 memperlihatkan hasilnya.

### 3.4 SB Admin 2 untuk panel admin

Panel admin memakai SB Admin 2 v4.1.4 (lokal di `assets/sbadmin`). Warna biru bawaan diganti hijau lewat `assets/css/admin-theme.css`. Layout, sidebar, dan topbar berada di `views/layouts` dan `views/partials`.

![Halaman login](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b05-login.png)

![Dashboard admin](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b06-dashboard.png)

### 3.5 CRUD mahasiswa

Fitur: tambah, ubah, detail, hapus, pencarian, dan pagination. NRP bersifat unik (indeks `UNIQUE` dan validasi). Pencarian dan pagination di model:

```php
private function _filter($q)
{
    if ($q !== '') {
        $this->db->group_start()
            ->like('nama', $q)->or_like('nrp', $q)->or_like('prodi', $q)
            ->group_end();
    }
}

public function cari($q, $limit, $offset)
{
    $this->_filter($q);
    return $this->db->order_by('id', 'DESC')->limit($limit, $offset)->get('mahasiswa')->result();
}
```

Penghapusan memakai modal konfirmasi dan method POST, sehingga data tidak bisa terhapus lewat tautan biasa.

![Daftar mahasiswa dengan pencarian dan pagination](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b07-list-mahasiswa.png)

Validasi gagal menampilkan pesan per kolom, termasuk NRP yang sudah terdaftar:

![Validasi gagal](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b08-tambah-validasi-gagal.png)

![Tambah berhasil dengan foto](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b09-tambah-sukses-dengan-foto.png)

![Edit data](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b10-edit.png)

![Konfirmasi hapus](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b12-hapus-konfirmasi.png)

### 3.6 Upload foto

Upload dibungkus library `Foto_upload`:

```php
$this->CI->load->library('upload', array(
    'upload_path'   => FCPATH . 'uploads/foto/',
    'allowed_types' => 'jpg|jpeg|png',
    'max_size'      => 2048,          // KB
    'encrypt_name'  => TRUE,
    'detect_mime'   => TRUE,
));
...
$info = @getimagesize($d['full_path']);   // cek ulang isi berkas
if (!$info || !in_array($info['mime'], array('image/jpeg', 'image/png'), TRUE)) {
    @unlink($d['full_path']);
    $this->error = 'Isi berkas bukan gambar JPG atau PNG yang valid.';
}
```

Form edit menampilkan preview foto lama. Saat foto diganti, berkas lama dihapus dari disk. Folder `uploads/` berisi `.htaccess` yang mematikan eksekusi PHP. Berkas `.php`, berkas palsu bernama `.jpg`, dan gambar di atas 2 MB ditolak.

![Upload ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b11-upload-ditolak.png)

### 3.7 Login dan role

Tabel `users` berisi `username`, `password_hash`, `nama`, dan `role` (`admin` atau `operator`). Password diperiksa dengan `password_verify`, dan sesi dibuat ulang saat login (`session->sess_regenerate(TRUE)`). Operator dapat melihat, menambah, dan mengubah data, tetapi tidak dapat menghapus dan tidak dapat membuka Kelola User. Aturan ini dideklarasikan di controller:

```php
class Mahasiswa extends MY_Controller
{
    protected $wajib_login = TRUE;
    protected $role_aksi   = array('hapus' => array('admin'));
}
```

![Operator tanpa tombol hapus](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b13-operator-tanpa-tombol-hapus.png)

![Halaman 403](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b14-403.png)

![Kelola user](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/b15-kelola-user.png)

## 4. Latihan 2 Soal 1: SIAKAD

### 4.1 Struktur data

```mermaid
erDiagram
    prodi ||--o{ mahasiswa : memiliki
    prodi ||--o{ dosen : memiliki
    prodi ||--o{ matkul : memiliki
    dosen ||--o{ mahasiswa : "dosen wali"
    dosen ||--o{ kelas : mengampu
    matkul ||--o{ kelas : dibuka
    periode ||--o{ kelas : berisi
    periode ||--o{ krs : untuk
    mahasiswa ||--o{ krs : mengisi
    krs ||--o{ krs_detail : berisi
    kelas ||--o{ krs_detail : dipilih
    users ||--o| mahasiswa : akun
    users ||--o| dosen : akun
    krs_detail {
        int krs_id
        int kelas_id
        int matkul_id
        string nilai
    }
    krs {
        int mahasiswa_id
        int periode_id
        string status
    }
    kelas {
        string hari
        time jam_mulai
        time jam_selesai
        int kuota
    }
```

Role: admin mengelola master data, dosen menginput nilai dan menyetujui KRS mahasiswa walinya, mahasiswa mengisi KRS dan melihat KHS serta transkrip. Master prodi, mahasiswa, dosen, mata kuliah, kelas, dan periode memakai `Crud_Controller` generik, sehingga satu kerangka dipakai ulang.

![Login SIAKAD](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s01-login.png)

![Dashboard admin](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s02-dashboard-admin.png)

![Master mata kuliah](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s03-master-matkul.png)

Jadwal dicek saat disimpan: jam selesai harus lebih besar dari jam mulai dan berformat `JJ:MM`.

![Kelas dan jadwal](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s04-jadwal.png)

### 4.2 Aturan bisnis KRS

| No | Aturan | Perilaku |
|---|---|---|
| 1 | Batas SKS | Maksimum 24 SKS. Jika IP semester lalu di bawah 3,00, maksimum 20 SKS |
| 2 | Kuota kelas | Kelas yang sudah penuh ditolak |
| 3 | Jadwal bentrok | Hari sama dan jam beririsan ditolak |
| 4 | Mata kuliah ganda | Mata kuliah yang sama tidak boleh diambil dua kali, juga tidak jika sudah lulus |
| 5 | Persetujuan | KRS berstatus draft, diajukan, lalu disetujui atau ditolak dosen wali |
| 6 | Perubahan | KRS yang sudah diajukan atau disetujui tidak dapat diubah mahasiswa |

Semua pemeriksaan berjalan di server dalam satu transaksi. Baris KRS dan baris kelas dikunci dengan `SELECT ... FOR UPDATE`, sehingga dua permintaan bersamaan tidak dapat melewati kuota atau batas SKS.

```php
$this->db->trans_begin();
$krs   = $this->db->query('SELECT * FROM krs WHERE id = ? FOR UPDATE', array($krs->id))->row();
$kelas = $this->db->query('SELECT ke.*, m.nama AS matkul, m.sks FROM kelas ke
    JOIN matkul m ON m.id = ke.matkul_id WHERE ke.id = ? FOR UPDATE', array($kelas_id))->row();
...
// jadwal bentrok: hari sama dan jam beririsan
$bentrok = $this->db->query('SELECT m.nama FROM krs_detail d
    JOIN kelas ke ON ke.id = d.kelas_id JOIN matkul m ON m.id = ke.matkul_id
    WHERE d.krs_id = ? AND ke.hari = ? AND ke.jam_mulai < ? AND ke.jam_selesai > ?',
    array($krs->id, $kelas->hari, $kelas->jam_selesai, $kelas->jam_mulai))->row();
```

```mermaid
flowchart TD
    A[Mahasiswa memilih kelas] --> B{Periode aktif dan KRS masih draft?}
    B -- tidak --> X[Ditolak]
    B -- ya --> C{Matkul sudah diambil atau sudah lulus?}
    C -- ya --> X
    C -- tidak --> D{Kuota masih ada?}
    D -- tidak --> X
    D -- ya --> E{Jadwal bentrok?}
    E -- ya --> X
    E -- tidak --> F{Total SKS melebihi batas?}
    F -- ya --> X
    F -- tidak --> G[Simpan lalu commit]
    G --> H[Mahasiswa mengajukan KRS]
    H --> I{Dosen wali}
    I -- setujui --> J[Disetujui]
    I -- tolak --> K[Ditolak dan dapat diperbaiki]
    K --> A
```

Mahasiswa Ida mengambil Struktur Data (Senin 07:30-10:00) lalu Jaringan Komputer. Basis Data (Senin 09:00-11:30) ditolak karena bentrok:

![KRS mahasiswa](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s05-krs-mahasiswa.png)

![KRS bentrok ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s06-krs-bentrok-ditolak.png)

Mahasiswa Bella memiliki IP semester lalu 2,81 sehingga batasnya 20 SKS. Menambah kelas 3 SKS pada KRS 18 SKS ditolak:

![Melebihi batas SKS ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s07-krs-lebih-sks-ditolak.png)

### 4.3 Dosen: persetujuan KRS dan nilai

Dosen wali melihat KRS mahasiswa walinya dan menyetujuinya. Dosen hanya dapat membuka kelas yang ia ampu. Nilai yang tersedia: A, AB, B, BC, C, D, E.

![Dosen menyetujui KRS](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s08-dosen-setujui-krs.png)

![Input nilai](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s09-input-nilai.png)

### 4.4 KHS dan transkrip

Bobot nilai: A = 4, AB = 3,5, B = 3, BC = 2,5, C = 2, D = 1, E = 0.

```
IP semester = jumlah (bobot x SKS) / jumlah SKS pada semester tersebut
IPK         = jumlah (bobot x SKS) / jumlah SKS seluruh semester
```

Contoh Aditya, semester Ganjil: (4 x 3 + 3,5 x 3 + 4 x 2) / 8 = 30,5 / 8 = 3,81. Setelah Pemrograman Web (A, 3 SKS): 42,5 / 11 = 3,86. Hanya KRS berstatus disetujui yang dihitung.

![KHS](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s10-khs.png)

Transkrip memiliki CSS `@media print` yang menyembunyikan sidebar dan tombol, sehingga siap dicetak. Screenshot berikut diambil dengan media `print`:

![Transkrip versi cetak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s11-transkrip-cetak.png)

Mahasiswa yang membuka halaman admin mendapat 403:

![Mahasiswa akses admin ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/s12-mahasiswa-akses-admin-403.png)

## 5. Latihan 2 Soal 2: Toko "Kios Komponen"

### 5.1 Struktur data

```mermaid
erDiagram
    users ||--o{ pesanan : membuat
    kategori ||--o{ produk : mengelompokkan
    pesanan ||--o{ pesanan_item : berisi
    produk ||--o{ pesanan_item : "dicatat di"
    produk {
        string nama
        int harga
        int stok
        string gambar
    }
    pesanan {
        string kode
        string status
        string kurir
        int ongkir
        string metode_bayar
        string resi
        string bukti_bayar
        int total
    }
    pesanan_item {
        string nama_produk
        int harga
        int qty
    }
```

Kolom `nama_produk` dan `harga` pada `pesanan_item` adalah salinan saat checkout. Perubahan harga produk di kemudian hari tidak mengubah pesanan lama.

Katalog memiliki lima kategori (Mikrokontroler, Sensor, Modul, Kabel & Konektor, Tools), pencarian, filter kategori, urut harga, dan halaman detail. Seed berisi 22 produk dengan gambar placeholder buatan sendiri.

![Katalog](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t01-katalog.png)

![Filter dan pencarian](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t02-filter-cari.png)

![Detail produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t03-detail.png)

### 5.2 Keranjang dan checkout

Keranjang disimpan di session lewat library `Belanja`. Tamu dapat mengisi keranjang. Saat checkout, tamu diarahkan ke login lalu dikembalikan ke checkout dengan keranjang yang sama.

![Keranjang](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t04-keranjang.png)

Checkout menerima alamat, kurir (JNE Reguler Rp 15.000, J&T Express Rp 18.000, SiCepat Reg Rp 12.000), dan metode transfer atau COD. Ongkir dihitung di server dari konfigurasi, bukan dari kiriman form.

![Checkout](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t05-checkout.png)

```mermaid
flowchart TD
    A[Pelanggan menekan Buat pesanan] --> B[Validasi form dan CSRF]
    B --> C[trans_begin]
    C --> D[SELECT produk FOR UPDATE<br/>urut berdasarkan id]
    D --> E{Stok cukup untuk semua item?}
    E -- tidak --> F[rollback dan pesan stok kurang]
    E -- ya --> G[INSERT pesanan]
    G --> H[INSERT item dengan harga salinan]
    H --> I[UPDATE stok = stok - qty]
    I --> J[commit]
    J --> K[Keranjang dikosongkan]
```

Pengecekan stok diulang di server di dalam transaksi, jadi data keranjang tidak dipercaya.

```php
$this->db->trans_begin();
$produk = $this->db->query('SELECT * FROM produk WHERE id IN (' . implode(',', $ids) . ') ORDER BY id FOR UPDATE')->result();
...
if ($qty < 1 || $qty > (int) $p->stok) {
    $this->db->trans_rollback();
    return array(FALSE, 'Stok ' . $p->nama . ' tidak mencukupi. Diminta ' . $qty . ', tersisa ' . (int) $p->stok . '.');
}
...
$this->db->insert('pesanan_item', array(..., 'nama_produk' => $p->nama, 'harga' => $p->harga, ...));
$this->db->query('UPDATE produk SET stok = stok - ? WHERE id = ?', array($qty, $p->id));
```

Raspberry Pi Pico W hanya bersisa 2. Memesan 5 ditolak dan stok tidak berubah:

![Stok kurang ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t06-stok-kurang-ditolak.png)

### 5.3 Pesanan pelanggan

Riwayat pesanan hanya menampilkan pesanan milik pengguna. Membuka pesanan orang lain menghasilkan 403. Bukti transfer diunggah lewat library `Image_upload` (jpg/jpeg/png, 2 MB, nama diacak, cek ulang MIME). Folder bukti tertutup (`Require all denied`) dan gambarnya disajikan lewat controller setelah memeriksa kepemilikan.

![Riwayat pesanan](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t07-pesanan-pelanggan.png)

![Upload bukti transfer](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t08-upload-bukti.png)

### 5.4 Admin

Admin mengelola produk (dengan gambar), kategori, dan pesanan. Status pesanan hanya dapat berpindah mengikuti alur berikut. Status Dikirim memerlukan nomor resi. Membatalkan pesanan mengembalikan stok.

```mermaid
stateDiagram-v2
    [*] --> MenungguPembayaran
    MenungguPembayaran --> Diproses
    MenungguPembayaran --> Dibatalkan
    Diproses --> Dikirim : nomor resi wajib
    Diproses --> Dibatalkan
    Dikirim --> Selesai
    Selesai --> [*]
    Dibatalkan --> [*]
```

![Daftar pesanan admin](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t09-admin-pesanan.png)

![Ubah status dan resi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t10-ubah-status-resi.png)

Laporan penjualan per bulan menghitung pesanan berstatus Diproses, Dikirim, dan Selesai dari harga salinan, ditambah lima produk terlaris.

![Laporan](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t11-laporan.png)

![CRUD produk](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t12-crud-produk.png)

Tampilan responsif pada lebar 390 px:

![Katalog mobile](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-09-codeigniter3/docs/images/t13-mobile-katalog.png)

## 6. Keamanan

| Ancaman | Penanganan |
|---|---|
| CSRF | `csrf_protection = TRUE`, semua form memakai `form_open()`, POST tanpa token mendapat 403 |
| Password | `password_hash` (bcrypt) dan `password_verify` |
| Session fixation | `sess_regenerate(TRUE)` saat login, `sess_regenerate_destroy = TRUE` |
| XSS | Keluaran view memakai `html_escape()` |
| SQL injection | Query Builder dan query dengan binding parameter |
| Akses tanpa hak | `MY_Controller` memeriksa login dan role sebelum method berjalan, 403 khusus |
| Upload berbahaya | Whitelist jpg/jpeg/png, maksimum 2 MB, `encrypt_name`, cek isi dengan `getimagesize`, `.htaccess` anti-eksekusi di `uploads/` |
| Bukti transfer | Folder tertutup, disajikan lewat controller dengan cek kepemilikan |
| Aksi merusak lewat tautan | Hapus dan ubah status hanya lewat POST |
| Race condition | Transaksi dengan `SELECT ... FOR UPDATE` pada KRS dan checkout |
| Cookie bentrok antar aplikasi | Nama cookie dan path per aplikasi (`bio_`, `sia_`, `toko_`) |
| Rahasia | Password database di `.env` yang di-gitignore |

## 7. Pengujian

Pengujian otomatis memakai Playwright (Chromium headless) dengan 40 tes: 13 untuk biodata, 12 untuk siakad, dan 15 untuk toko. Hasil terakhir: 40 lulus. Log PHP dan log CodeIgniter tidak memuat warning atau notice setelah seluruh tes berjalan.

| No | Skenario | Hasil yang Diharapkan | Hasil |
|---|---|---|---|
| 1 | Buka `/biodata`, `/tentang`, `/kontak`, `/minat/steganalisis` | Halaman tampil, parameter terbaca | Lulus |
| 2 | Tamu membuka `/admin`, `/krs`, `/pesanan` | Diarahkan ke login | Lulus |
| 3 | POST login tanpa token CSRF | Ditolak 403 | Lulus |
| 4 | Tambah mahasiswa dengan NRP yang sudah ada | Pesan "NRP sudah terdaftar" | Lulus |
| 5 | Pencarian dan pagination daftar mahasiswa | Hasil sesuai, halaman berpindah | Lulus |
| 6 | Upload `.php`, berkas palsu `.jpg`, dan gambar di atas 2 MB | Ketiganya ditolak | Lulus |
| 7 | Ganti foto mahasiswa | Berkas lama terhapus dari disk | Lulus |
| 8 | Operator menghapus mahasiswa, membuka Kelola User | Tombol tidak ada, POST dan halaman 403 | Lulus |
| 9 | Admin menambah dan menghapus user | Data berubah, flash tampil | Lulus |
| 10 | Mahasiswa mengambil kelas yang bentrok | Ditolak dengan nama matkul yang bentrok | Lulus |
| 11 | Mahasiswa IP 2,81 melewati 20 SKS | Ditolak dengan alasan IP | Lulus |
| 12 | Mengambil matkul yang sama dua kali (POST paksa) | Ditolak | Lulus |
| 13 | Dosen wali menyetujui KRS, lalu membuka KRS bukan walinya | Disetujui, lalu 403 | Lulus |
| 14 | Dosen menginput nilai, lalu membuka kelas dosen lain | Nilai tersimpan, lalu 403 | Lulus |
| 15 | KHS dan IPK mahasiswa | IP 3,81 dan IPK 3,86 | Lulus |
| 16 | Transkrip dalam media print | Sidebar tersembunyi, kop tampil | Lulus |
| 17 | Mahasiswa membuka `/admin/mahasiswa` | 403 | Lulus |
| 18 | Filter kategori, pencarian, urut harga | Hasil dan urutan sesuai | Lulus |
| 19 | Tamu checkout, login, lanjut | Kembali ke checkout dengan keranjang utuh | Lulus |
| 20 | Pesan Pico W sebanyak 5 (stok 2) | Ditolak dan stok tetap 2 | Lulus |
| 21 | Checkout berhasil | Stok berkurang, harga item tersalin | Lulus |
| 22 | Upload bukti `.php` lalu `.png` | `.php` ditolak, `.png` diterima | Lulus |
| 23 | Pelanggan membuka pesanan orang lain dan `/admin` | 403 | Lulus |
| 24 | Admin menaikkan status tanpa resi, lalu dengan resi | Tanpa resi ditolak, dengan resi Dikirim | Lulus |
| 25 | Admin melompati status lewat POST | Ditolak | Lulus |
| 26 | Pelanggan membatalkan pesanan | Stok kembali | Lulus |
| 27 | Laporan per bulan | Total per bulan sesuai seed | Lulus |
| 28 | CRUD produk dengan gambar | Data dan slug tersimpan | Lulus |
| 29 | Katalog pada lebar 390 px | Tidak ada scroll horizontal | Lulus |

## 8. Kendala dan Solusi

| Kendala | Penyebab | Solusi |
|---|---|---|
| Error `Failed to initialize storage module` saat session dimulai | `sess_save_path` bernilai `NULL` pada driver `files` | Diatur ke `APPPATH . 'cache/sessions'` pada ketiga aplikasi |
| Deprecation PHP 8.1 `ctype_digit(): Argument of type null` | `system/libraries/Pagination.php` di CodeIgniter 3.1.13 memanggil `ctype_digit` dengan `null` | Patch kecil: nilai di-cast `(string)`. Ditandai komentar `PATCH Minggu 9`. `error_reporting` tidak dimatikan |
| Controller `Keranjang` dan library `Keranjang` bentrok | CodeIgniter memuat class dengan nama yang sama | Library diganti nama menjadi `Belanja` |
| Tes upload 2 MB gagal: pesan "exceeds the maximum allowed size in your PHP configuration" | Fixture lebih dari 4 MB, sehingga PHP menolaknya (`upload_max_filesize`) sebelum aturan 2 MB CodeIgniter bekerja | Fixture dibuat 1700 x 1700 (sekitar 3 MB), di antara 2 MB dan 4 MB, sehingga yang menolak adalah CodeIgniter |
| Pesan error upload dan validasi berbahasa Inggris | Bahasa bawaan CodeIgniter | `upload_lang.php` dan `form_validation_lang.php` berbahasa Indonesia di `application/language/english/` |
| Validasi jam `regex_match[...]` tidak jalan | Tanda `\|` di dalam regex dianggap pemisah aturan | Diganti callback publik `_format_jam` |
| File upload dan log tidak dapat ditulis dari container | UID `www-data` di container berbeda dengan pemilik folder di host | `Dockerfile` menyamakan UID dan GID `www-data` dengan pengguna host (argumen `UID`/`GID`) |
| Angka "403" tertimpa kotak abu-abu di SIAKAD | Kelas `.error` bawaan SB Admin 2 membuat efek glitch | View memakai kelas lain (`kode-galat`) |
| Sidebar SB Admin 2 menciut pada screenshot full page | `fullPage` memicu event resize, dan SB Admin 2 menciutkan sidebar | Tinggi viewport diatur sesuai halaman, lebar tetap 1366 px |
| Sidebar admin toko berwarna terang dan teksnya tidak terbaca | `.offcanvas-md` Bootstrap 5.3 memaksa latar transparan pada layar lebar | Latar sidebar diberi `!important` |
| Nama bulan laporan berbahasa Inggris | `date('F')` mengikuti locale PHP | Helper `bulan_indonesia()` |

## 9. Tautan

Folder tugas di GitHub: https://github.com/Sakuya133/PBKK/tree/master/minggu-09-codeigniter3
