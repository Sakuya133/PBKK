# TIKETIN — Online Ticket Booking & Management System

| Nama | NRP |
| --- | --- |
| Ida Bagus Gde Dimas Sutha Maha | 5025241218 |
| Mayandra Suhaira Frisiandi | 5025241240 |
| Hidayah Nur Septiani | 5025241247 |

Kelas: Pemrograman Berbasis Kerangka Kerja (PBKK) (C)

Repositori: https://github.com/Sakuya133/PBKK/tree/master/minggu-14-tiketin

## 1. Ringkasan dan Konsep Inti

TIKETIN adalah aplikasi web pemesanan tiket acara. Penyelenggara (organizer) membuat acara dan kategori tiket. Pembeli (customer) memilih tiket, membuat booking, membayar, lalu menerima e-ticket berisi QR Code. Petugas (officer) memindai QR Code di pintu masuk. Admin dan organizer melihat dashboard serta laporan. Aplikasi dibuat dengan CodeIgniter 4 mengikuti dokumen PRD `docs/modul/PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf`.

Gaya kode sengaja sederhana. Logika ada di controller, query ada di model atau Query Builder, tanpa service layer dan tanpa repository. Setiap bagian diberi komentar pendek. Hal yang kritis (stok, pembayaran, check-in) tetap aman dan dikomentari.

![Katalog acara](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/01-katalog.png)

### Konsep inti

**Rumus stok.** Setiap kategori tiket punya tiga angka: `quota`, `reserved_qty`, dan `sold_qty`.

```text
Available = Quota - Reserved - Sold
```

- Booking baru menambah `reserved_qty` (tiket "ditahan" selama belum dibayar).
- Booking kedaluwarsa atau dibatalkan mengurangi `reserved_qty` (tiket kembali dijual).
- Pembayaran lunas memindahkan jumlahnya dari `reserved_qty` ke `sold_qty`.
- Refund mengurangi `sold_qty`.

**Rumus total.** `Total = (Harga x Jumlah) + Biaya admin - Diskon`. Biaya admin awal Rp5.000 per booking dan diskon Rp0 (contoh PRD 11.1). Total selalu dihitung ulang di server dari harga di database. Harga yang dikirim browser diabaikan.

**Batas bayar.** Booking harus dibayar dalam 15 menit. Nilai ini dapat diubah lewat `tiketin.paymentTimeLimit` di `.env`. Setelah batas lewat, booking menjadi Expired dan stoknya dilepas, baik lewat perintah `php spark tiketin:expire` maupun otomatis saat ada permintaan yang menyentuh data itu.

**Alur status.**

```mermaid
stateDiagram-v2
    [*] --> Pending: booking dibuat, stok ditahan (reserved)
    Pending --> Paid: pembayaran lunas, stok pindah ke sold, e-ticket terbit
    Pending --> Expired: lewat batas bayar, stok dilepas
    Pending --> Cancelled: dibatalkan customer, stok dilepas
    Paid --> Refunded: refund manual admin, tiket dibatalkan, sold berkurang
    Expired --> [*]
    Cancelled --> [*]
    Refunded --> [*]
    Paid --> [*]
```

| Objek | Status | Keterangan |
| --- | --- | --- |
| Booking | Pending, Paid, Expired, Cancelled, Refunded | Diubah hanya lewat transisi yang sah |
| Pembayaran | Pending, Paid, Failed, Expired, Refunded | Satu booking boleh punya beberapa percobaan bayar, hanya satu yang sukses |
| E-ticket | Valid, Used, Cancelled | Valid menjadi Used saat check-in, Cancelled saat refund |

## 2. Teknologi dan Cara Menjalankan

| Komponen | Versi |
| --- | --- |
| PHP | 8.3.38 (container Docker `php:8.3-cli`) |
| CodeIgniter | 4.7.7 |
| Database | MariaDB 11.8 |
| Composer | 2.11.4 |
| Bootstrap, Bootstrap Icons | 5.3.3, 1.11.3 (berkas lokal, tanpa CDN) |
| Font Poppins | berkas lokal |
| PHPUnit | 10.5.67 |
| Playwright | 1.65.2 (Chromium) untuk uji alur dan screenshot |

Library pihak ketiga hanya dipakai bila perlu:

| Library | Dipakai untuk |
| --- | --- |
| dompdf/dompdf 3.1.6 | PDF e-ticket dan PDF laporan |
| phpoffice/phpspreadsheet 5.13.0 | Laporan Excel |
| chillerlan/php-qrcode 6.0.1 | Membuat QR Code |
| html5-qrcode (berkas lokal) | Pemindai QR lewat kamera di halaman check-in |
| Chart.js 4.6.3 (berkas lokal) | Grafik dashboard |

PHP tidak terpasang di komputer pengembang, sehingga semua perintah PHP dijalankan di container Docker.

### Cara menjalankan

```bash
cd minggu-14-tiketin

# 1. salin berkas konfigurasi lalu isi kata sandi (berkas .env tidak ikut di-commit)
cp .env.example .env
cp tiketin/env.example tiketin/.env
# kata sandi database di tiketin/.env harus sama dengan DB_PASSWORD di .env
# isi juga tiketin.webhookSecret dengan teks acak yang panjang

# 2. jalankan database dan container PHP
docker compose up -d --build

# 3. pasang dependensi, buat tabel, isi data contoh
docker compose exec php composer install
docker compose exec php php spark migrate
docker compose exec php php spark db:seed DatabaseSeeder

# 4. jalankan server
docker compose exec php php spark serve --host 0.0.0.0 --port 8083
```

Buka `http://localhost:8083`. Database dapat diakses dari komputer pada port `3311`.

Perintah lain:

```bash
# booking yang melewati batas bayar dijadikan Expired dan stoknya dilepas
docker compose exec php php spark tiketin:expire

# pengujian otomatis (database uji terpisah: db_tiketin_test)
docker compose exec php vendor/bin/phpunit --testdox

# uji alur lengkap di browser, sekaligus membuat ulang gambar dokumentasi
cd e2e && npm install && npx playwright install chromium && cd ..
bash e2e/jalankan.sh
```

### Akun demo

| Peran | Email | Password |
| --- | --- | --- |
| Admin | admin@tiketin.test | Admin12345 |
| Organizer | organizer1@tiketin.test, organizer2@tiketin.test | Organizer12345 |
| Officer | officer1@tiketin.test, officer2@tiketin.test | Officer12345 |
| Customer | customer1@tiketin.test, customer2@tiketin.test, customer3@tiketin.test | Customer12345 |

Seeder juga mengisi 10 acara (satu draft dan satu sudah lewat), kategori tiket, serta contoh transaksi: 6 booking Paid, 2 Pending, 1 Expired, 1 Cancelled, beberapa check-in, dan contoh log callback.

## 3. ERD dan Penjelasan Tabel

```mermaid
erDiagram
    roles ||--o{ users : "punya peran"
    users ||--o{ events : "organizer"
    event_categories ||--o{ events : "kategori"
    events ||--o{ ticket_categories : "punya"
    events ||--o{ event_officers : "petugas"
    users ||--o{ event_officers : "ditugaskan"
    users ||--o{ bookings : "memesan"
    events ||--o{ bookings : "untuk acara"
    bookings ||--o{ booking_items : "berisi"
    ticket_categories ||--o{ booking_items : "dipesan"
    bookings ||--o{ payments : "dibayar lewat"
    payments ||--o{ payment_logs : "callback"
    booking_items ||--o{ e_tickets : "menerbitkan"
    e_tickets ||--o{ check_ins : "dipindai"
    users ||--o{ check_ins : "petugas"
    users ||--o{ activity_logs : "aktivitas"
    roles { int id PK
        string role_name }
    users { int id PK
        int role_id FK
        string name
        string email
        string password
        string status
        datetime deleted_at }
    event_categories { int id PK
        string category_name }
    events { int id PK
        int organizer_id FK
        int category_id FK
        string event_name
        string slug
        string poster
        date event_date
        string status
        datetime deleted_at }
    ticket_categories { int id PK
        int event_id FK
        string ticket_name
        decimal price
        int quota
        int reserved_qty
        int sold_qty
        int max_per_order
        datetime sale_start
        datetime sale_end
        string status }
    bookings { int id PK
        string booking_code
        int user_id FK
        int event_id FK
        decimal total_amount
        string status
        datetime expired_at }
    booking_items { int id PK
        int booking_id FK
        int ticket_category_id FK
        int quantity
        decimal unit_price
        json attendees }
    payments { int id PK
        int booking_id FK
        string payment_reference
        string payment_method
        decimal amount
        string payment_status
        datetime paid_at }
    payment_logs { int id PK
        int payment_id FK
        string gateway_event_id
        int signature_valid
        string result
        datetime processed_at }
    e_tickets { int id PK
        int booking_item_id FK
        string ticket_code
        string qr_token
        string status }
    check_ins { int id PK
        int e_ticket_id FK
        int officer_id FK
        datetime checkin_time
        string status }
    event_officers { int id PK
        int event_id FK
        int officer_id FK }
    activity_logs { int id PK
        int user_id FK
        string activity }
```

Ada 13 tabel sesuai PRD bagian 8. Semuanya dibuat lewat migration CodeIgniter.

| Tabel | Fungsi |
| --- | --- |
| `roles` | Empat peran: admin, organizer, officer, customer |
| `users` | Akun pengguna. Password disimpan dengan `password_hash`. Memakai soft delete |
| `event_categories` | Kategori acara (Konser, Seminar, dan lain-lain) |
| `events` | Data acara. `slug` untuk alamat, `status` draft/published/archived, soft delete |
| `ticket_categories` | Kategori tiket: harga, kuota, `reserved_qty`, `sold_qty`, batas per pesanan, periode jual. Ada constraint `CHECK (reserved_qty + sold_qty <= quota)` |
| `bookings` | Satu pesanan. Menyimpan subtotal, biaya admin, diskon, total, status, dan `expired_at` |
| `booking_items` | Rincian tiket dalam booking, dengan harga satuan saat dipesan dan nama peserta (JSON) |
| `payments` | Percobaan pembayaran, referensi unik, metode, nominal, status |
| `payment_logs` | Log setiap callback gateway: event id, tanda tangan valid atau tidak, hasil, waktu diproses |
| `e_tickets` | Satu baris per peserta: kode tiket, token QR acak, status |
| `check_ins` | Riwayat pemindaian (berhasil atau ditolak) beserta petugas dan catatan |
| `event_officers` | Penugasan petugas ke acara |
| `activity_logs` | Jejak aktivitas penting admin dan transaksi (NFR-015) |

Kolom di luar daftar PRD: `users.deleted_at`, `events.deleted_at` (soft delete), `bookings.buyer_name/buyer_email/buyer_phone` (FR-030), `booking_items.attendees` (nama peserta per tiket), `check_ins.note` (alasan penolakan), `payment_logs.result` (hasil pemrosesan callback).

![Constraint CHECK pada tabel ticket_categories](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/95-terminal-constraint-stok.png)

![Migrasi 13 tabel dan seeder](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/91-terminal-migrate-seed.png)

## 4. Implementasi per Modul

Urutan mengikuti PRD. Kode di bawah adalah kutipan dari berkas aslinya (dipendekkan seperlunya).

### 4.1 Autentikasi dan RBAC (FR-001 sampai FR-003, FR-006)

Pengguna mendaftar sebagai customer. Peran tidak bisa dipilih sendiri dari form. Login memeriksa password dengan `password_verify`, akun nonaktif ditolak, dan percobaan gagal dibatasi 5 kali per 5 menit untuk kombinasi IP dan email. Hak akses dijaga filter `auth` dan `role:...` di `app/Config/Routes.php`.

```php
// batasi percobaan gagal: 5 kali per 5 menit untuk kombinasi IP + email (anti brute force)
$kunci  = 'gagal_login_' . md5($this->request->getIPAddress() . '|' . $email);
$gagal  = (int) cache($kunci);
if ($gagal >= 5) {
    return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan gagal. Coba lagi dalam 5 menit.');
}
if ($user === null || ! password_verify($password, $user['password'])) {
    cache()->save($kunci, $gagal + 1, 300);
    catat_log('login_gagal', 'Login gagal untuk ' . $email, $user['id'] ?? null);
    // pesan yang sama untuk email salah dan password salah
}
```

![Validasi registrasi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/06-registrasi-validasi.png)

![Registrasi berhasil](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/07-registrasi-berhasil.png)

![Login gagal](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/08-login-gagal.png)

![Dashboard customer](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/09-dashboard-customer.png)

![Tamu dialihkan ke halaman login](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/81-tamu-dialihkan-ke-login.png)

![Customer membuka halaman admin: akses ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/80-akses-ditolak.png)

### 4.2 Manajemen Pengguna (FR-005, FR-007)

Admin dapat menambah, mengubah, menonaktifkan, dan menghapus akun. Admin tidak bisa menonaktifkan atau menghapus akunnya sendiri. Akun nonaktif tidak bisa masuk, termasuk bila sesinya masih ada. Semua aksi tercatat di log aktivitas.

![Data pengguna](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/37-pengguna.png)

![Form pengguna](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/38-pengguna-form.png)

![Log aktivitas](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/39-log-aktivitas.png)

### 4.3 Manajemen Acara (FR-008 sampai FR-017)

Admin dan organizer menambah, mengubah, mengarsipkan, dan menghapus acara (soft delete). Organizer hanya melihat acaranya sendiri. Upload poster divalidasi dari isi berkas, lalu gambar dibuat ulang dengan GD dan disimpan dengan nama acak. Katalog publik hanya menampilkan acara berstatus published yang belum lewat, dengan pencarian, filter kategori, filter tanggal, dan urutan.

```php
// cek tipe dari ISI berkas, bukan dari nama atau tipe kiriman browser
$mime  = (new finfo(FILEINFO_MIME_TYPE))->file($jalur);
$peta  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (! isset($peta[$mime])) {
    return [false, 'Poster harus berupa gambar JPG, PNG, atau WEBP.'];
}
// gambar dibaca lalu disimpan ulang (menghapus kode tersembunyi), nama acak 24 heksadesimal
```

```php
// organizer yang membuka acara milik orang lain mendapat 404 (bukan 403), agar keberadaannya tidak bocor
if (peran() === 'organizer' && (int) $event['organizer_id'] !== user_id()) {
    throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
}
```

![Katalog](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/01-katalog.png)

![Pencarian](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/02-katalog-pencarian.png)

![Filter kategori dan urutan harga](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/03-katalog-filter-kategori.png)

![Katalog di HP](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/04-katalog-hp.png)

![Detail acara](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/05-detail-acara.png)

![Data acara (admin)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/31-admin-daftar-acara.png)

![Upload poster palsu ditolak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/32-upload-poster-palsu-ditolak.png)

![Acara tersimpan dengan poster sah](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/33-acara-tersimpan.png)

![Kategori acara](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/36-kategori-acara.png)

### 4.4 Manajemen Tiket (FR-018 sampai FR-025)

Setiap acara punya beberapa kategori tiket dengan harga, kuota, batas per pesanan, periode jual, dan status aktif. Status penjualan dihitung satu fungsi (`status_penjualan`): nonaktif, belum dibuka, sudah ditutup, habis, atau dijual. Penjualan berhenti otomatis saat stok habis. Admin juga menugaskan petugas check-in per acara.

![Form kategori tiket](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/34-tiket-form.png)

![Kelola tiket dan petugas](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/35-acara-kelola-tiket-petugas.png)

![Pilih tiket](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/10-pilih-tiket.png)

### 4.5 Booking (FR-026 sampai FR-035)

Booking dibuat dalam satu transaksi database. Baris kategori tiket dikunci dengan `SELECT ... FOR UPDATE` supaya dua pembeli tidak mendapat tiket terakhir yang sama. Kategori dikunci berurutan menurut id agar tidak terjadi deadlock. Harga diambil dari database.

```php
// mulai transaksi
$db->transBegin();
$ids = array_keys($pilihan);
sort($ids);   // urutan kunci tetap, mencegah deadlock
foreach ($ids as $idTiket) {
    // kunci baris supaya dua orang tidak rebutan tiket terakhir
    $tiket = $db->query('SELECT * FROM ticket_categories WHERE id = ? AND event_id = ? FOR UPDATE', [$idTiket, (int) $event['id']])->getRowArray();

    // cek stok cukup
    $sisa = stok_tersedia($tiket);   // quota - reserved - sold
    if ($sisa < $jumlah) {
        $db->transRollback();
        return redirect()->to(site_url('events/' . $slug))->with('error', 'Stok tiket ' . $tiket['ticket_name'] . ' tinggal ' . $sisa . '.');
    }

    // harga dari database, nilai harga dari browser diabaikan
    $subtotal += (float) $tiket['price'] * $jumlah;

    // potong stok: tambah reserved
    $db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$jumlah, $idTiket]);
}
// total = harga x jumlah + biaya admin - diskon, batas bayar = sekarang + 15 menit
```

Booking yang dibatalkan atau kedaluwarsa dilepas stoknya oleh satu fungsi di model, juga dalam transaksi dan dengan kunci baris.

```php
// kunci baris booking supaya tidak diproses dua kali bersamaan
$booking = $db->query('SELECT id, status FROM bookings WHERE id = ? FOR UPDATE', [(int) $idBooking])->getRowArray();
if ($booking === null || $booking['status'] !== 'pending') {
    $db->transComplete();
    return false;
}
// kembalikan stok reserved untuk tiap item
$db->query('UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0) WHERE id = ?', [...]);
```

![Checkout](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/11-checkout.png)

![Stok tidak cukup](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/19-stok-tidak-cukup.png)

![Booking menunggu pembayaran dengan hitung mundur](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/12-booking-menunggu-bayar.png)

![Booking kedaluwarsa](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/20-booking-kedaluwarsa.png)

![Booking dibatalkan](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/21-booking-dibatalkan.png)

![Pesanan saya](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/23-pesanan-saya.png)

![Kedaluwarsa otomatis lewat perintah spark](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/92-terminal-expire.png)

### 4.6 Pembayaran (FR-036 sampai FR-044)

Customer memilih metode: Virtual Account, QRIS, E-Wallet, Transfer Bank, atau Konfirmasi Manual. Empat metode pertama diarahkan ke simulator payment gateway buatan sendiri di `/gateway/{referensi}`. Simulator memanggil `POST /webhooks/payment` di server yang sama dengan tanda tangan HMAC, seperti gateway sungguhan. Konfirmasi Manual menunggu verifikasi admin.

Webhook memeriksa berurutan: tanda tangan, kelengkapan data, event yang sudah pernah diproses, referensi pembayaran, kesesuaian nominal, lalu transisi status. Setiap callback disimpan di `payment_logs`.

```php
// ambil body mentah, tanda tangan dihitung dari body yang persis sama
$body = (string) $this->request->getBody();
$tandaTangan = (string) $this->request->getHeaderLine('X-Signature');

// cek tanda tangan HMAC-SHA256 dengan hash_equals
$seharusnya = hash_hmac('sha256', $body, $rahasia);
if (! hash_equals($seharusnya, $tandaTangan)) {
    $this->simpanLog(null, '', $body, 0, 'ditolak: tanda tangan tidak valid', false);
    return $this->respond(['status' => 'rejected', 'message' => 'Tanda tangan tidak valid.'], 401);
}

// tolak event yang sudah pernah diproses (replay)
$sudah = $db->table('payment_logs')->where('gateway_event_id', $idEvent)
    ->where('signature_valid', 1)->where('processed_at IS NOT NULL')->countAllResults();
if ($sudah > 0) { /* balas duplicate, tidak diproses lagi */ }

// nominal harus sama dengan tagihan
if (round((float) $data['amount'], 2) !== round((float) $pembayaran['amount'], 2)) { /* ditolak */ }
```

Pelunasan dilakukan satu fungsi yang dipakai webhook dan verifikasi manual admin. Semua langkah ada dalam satu transaksi: status pembayaran, status booking, stok (reserved ke sold), dan penerbitan e-ticket.

```php
// kunci baris payment dan booking supaya callback ganda tidak diproses dua kali
$payment = $db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [(int) $idPayment])->getRowArray();
$booking = $db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [(int) $payment['booking_id']])->getRowArray();

// hanya transisi pending -> paid yang sah
if ($payment['payment_status'] !== 'pending' || $booking['status'] !== 'pending') {
    return [false, 'Transisi status tidak sah.'];
}
// pembayaran yang datang setelah batas bayar ditolak
if ($booking['expired_at'] < date('Y-m-d H:i:s')) {
    return [false, 'Batas waktu pembayaran sudah lewat.'];
}
// pindahkan stok dari reserved ke sold
$db->query('UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0), sold_qty = sold_qty + ? WHERE id = ?', [...]);
```

![Simulator gateway](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/13-gateway-simulator.png)

![Booking lunas](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/14-booking-lunas.png)

![Konfirmasi manual menunggu verifikasi](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/22-pembayaran-manual-menunggu.png)

![Riwayat pembayaran customer](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/24-riwayat-pembayaran.png)

![Pembayaran pending di panel admin](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/42-admin-pembayaran-pending.png)

![Pembayaran diverifikasi admin](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/43-pembayaran-diverifikasi.png)

![Log callback gateway](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/44-admin-pembayaran-log-webhook.png)

![Data booking (admin)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/40-admin-booking.png)

![Detail booking (admin)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/41-admin-booking-detail.png)

![Refund manual](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/47-refund-berhasil.png)

### 4.7 E-Ticket (FR-045 sampai FR-051)

E-ticket terbit otomatis setelah pembayaran lunas, satu per peserta. Kode tiket berbentuk `TKT-XXXXXXXXXX`. QR Code berisi token acak 32 karakter heksadesimal, bukan nomor urut, sehingga tidak bisa ditebak. Customer melihat tiket di halaman "Tiket Saya" dan mengunduhnya sebagai PDF.

```php
// token untuk QR code: acak, 32 karakter heksadesimal
function token_qr()
{
    return bin2hex(random_bytes(16));
}
```

![Tiket saya](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/15-tiket-saya.png)

![E-ticket dengan QR Code](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/16-etiket-qr.png)

![E-ticket di HP](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/17-etiket-qr-hp.png)

![E-ticket PDF](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/18-etiket-pdf.png)

![Data e-tiket (admin)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/45-admin-etiket.png)

### 4.8 Check-in Petugas (FR-052 sampai FR-060)

Petugas memilih acara yang ditugaskan kepadanya, lalu memindai QR Code dengan kamera atau mengetik kode secara manual. Hasil ditampilkan dengan warna: hijau (berhasil), kuning (sudah dipakai), merah (tidak valid, acara lain, belum dibayar, dibatalkan). Check-in bersifat atomik: perubahan status hanya berhasil bila tiket masih `valid`, sehingga dua petugas yang memindai tiket yang sama bersamaan tidak akan sama-sama lolos.

```php
// check-in atomik: hanya satu permintaan yang berhasil mengubah valid menjadi used
$db->query("UPDATE e_tickets SET status = 'used' WHERE id = ? AND status = 'valid'", [(int) $tiket['id']]);
if ($db->affectedRows() === 1) {
    // satu-satunya pemenang: catat waktu dan petugas
    $db->table('check_ins')->insert([...'status' => 'success']);
    return $this->balas('hijau', 'Check-in berhasil', 'Silakan masuk.', $info, $idEvent);
}
// gagal berarti tiket sudah dipakai (oleh permintaan lain)
return $this->balas('kuning', 'Tiket sudah dipakai', 'Tiket ini sudah check-in pada ' . $kapan . '.', $info, $idEvent);
```

Kamera hanya dapat dipakai lewat `localhost` atau HTTPS (aturan browser). Input manual selalu tersedia sebagai cadangan.

![Halaman check-in](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/70-checkin-halaman.png)

![Check-in berhasil](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/71-checkin-berhasil.png)

![Tiket sudah dipakai](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/72-checkin-sudah-dipakai.png)

![Tiket tidak valid](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/73-checkin-tidak-valid.png)

![Tiket acara lain](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/74-checkin-acara-lain.png)

![Check-in di HP: berhasil](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/75-checkin-hp-berhasil.png)

![Check-in di HP: sudah dipakai](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/76-checkin-hp-sudah-dipakai.png)

![Check-in di HP: tidak valid](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/77-checkin-hp-tidak-valid.png)

![Pemindai kamera menyala (kamera palsu bawaan Chromium untuk pengujian)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/78-checkin-kamera-hp.png)

![Rekap kehadiran (admin)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/46-admin-kehadiran.png)

### 4.9 Laporan dan Dashboard (FR-061 sampai FR-068)

Ada tujuh laporan: Daftar Acara, Penjualan Tiket, Transaksi Pembayaran, Pendapatan per Acara, Penjualan per Kategori Tiket, Daftar Peserta, dan Kehadiran Peserta. Semuanya dapat difilter menurut acara dan rentang tanggal, ditampilkan di web, serta diunduh sebagai PDF atau Excel. Pada file Excel, sel teks yang diawali `=`, `+`, `-`, atau `@` diberi tanda kutip di depan agar tidak dibaca sebagai rumus (mencegah formula injection). Dashboard menampilkan ringkasan angka dan tiga grafik. Organizer hanya melihat data acaranya.

```php
// isi: nilai selalu ditulis sebagai teks atau angka, tidak pernah sebagai rumus
// cegah formula injection: sel yang diawali = + - @ diberi tanda kutip di depan
if ($teks !== '' && strpos('=+-@', $teks[0]) !== false) {
    $teks = "'" . $teks;
}
$sel->setValueExplicit($teks, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
```

![Dashboard admin](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/30-dashboard-admin.png)

![Laporan penjualan](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/50-laporan-penjualan.png)

![Laporan pendapatan per acara](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/51-laporan-pendapatan.png)

![Hasil PDF](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/52-laporan-pdf.png)

![Isi file Excel (dirender dari file .xlsx hasil unduhan)](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/53-laporan-excel.png)

![Dashboard organizer](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/60-dashboard-organizer.png)

![Daftar acara organizer](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/61-organizer-daftar-acara.png)

![Organizer membuka acara milik orang lain: 404](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/62-organizer-acara-lain-404.png)

![Organizer membuka halaman khusus admin: 403](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/63-organizer-akses-ditolak.png)

## 5. Hak Akses per Peran

| Fitur | Tamu | Customer | Officer | Organizer | Admin |
| --- | --- | --- | --- | --- | --- |
| Lihat katalog dan detail acara | Ya | Ya | Ya | Ya | Ya |
| Registrasi dan login | Ya | | | | |
| Membuat booking, membayar, batal | | Ya | | | |
| Riwayat pesanan, pembayaran, tiket saya, unduh PDF | | Ya (milik sendiri) | | | |
| Check-in tiket | | | Ya (acara yang ditugaskan) | Ya (acaranya) | Ya (semua) |
| Kelola acara dan kategori tiket | | | | Ya (acaranya) | Ya (semua) |
| Menugaskan petugas | | | | Ya (acaranya) | Ya (semua) |
| Lihat booking, pembayaran, e-tiket, kehadiran | | | | Ya (acaranya) | Ya (semua) |
| Laporan PDF dan Excel, dashboard | | | | Ya (acaranya) | Ya (semua) |
| Verifikasi pembayaran manual | | | | | Ya |
| Refund manual | | | | | Ya |
| Kelola pengguna dan kategori acara | | | | | Ya |
| Log aktivitas | | | | | Ya |

Aturan ini diterapkan di server lewat filter `auth` dan `role`, serta pengecekan kepemilikan data di controller. Menyembunyikan menu saja tidak dianggap cukup.

## 6. Keamanan

| Ancaman | Mitigasi di TIKETIN |
| --- | --- |
| Oversell atau race condition saat rebutan tiket terakhir | Transaksi database, `SELECT ... FOR UPDATE` pada baris kategori tiket, kunci berurutan menurut id, dan `CHECK (reserved_qty + sold_qty <= quota)` sebagai lapisan terakhir. Dibuktikan dengan uji 8 pembeli serentak |
| Manipulasi harga dari browser | Harga dan total dihitung ulang di server dari database. Nilai harga dari form diabaikan |
| Webhook palsu | Tanda tangan HMAC-SHA256 pada body mentah, dibandingkan dengan `hash_equals`. Rahasia disimpan di `.env` |
| Webhook diulang (replay) | Event id yang sudah diproses ditolak. Transisi status hanya dari pending ke paid, dengan kunci baris |
| Nominal callback tidak sesuai | Nominal callback dibandingkan dengan tagihan di database |
| Tiket ganda atau dipakai dua kali | Token QR acak 128 bit. Check-in memakai `UPDATE ... WHERE status = 'valid'` dan memeriksa jumlah baris yang berubah |
| IDOR antar organizer dan antar customer | Setiap query dibatasi kepemilikan. Data milik orang lain menghasilkan 404 |
| Upload berkas berbahaya | Batas 2 MB, tipe dari isi berkas, gambar dibuat ulang dengan GD, nama acak. Folder upload juga punya `.htaccess` yang memblokir eksekusi skrip (berlaku di Apache, sedangkan server bawaan PHP tidak membaca berkas itu, jadi perlindungan utamanya adalah pembuatan ulang gambar dan ekstensi yang dipaksa) |
| CSRF | Filter CSRF aktif global. Satu-satunya pengecualian adalah `webhooks/*`, yang dilindungi tanda tangan. Token diperbarui di halaman check-in |
| XSS | Keluaran di view memakai `esc()`. Nama acara berisi skrip tampil sebagai teks |
| SQL injection | Query Builder dan query berparameter. Kueri mentah selalu memakai tanda tanya |
| Brute force login | Maksimal 5 percobaan gagal per 5 menit untuk kombinasi IP dan email, pesan galat sama untuk email salah dan password salah |
| Penyimpanan password | `password_hash` dengan algoritma bawaan PHP |
| Formula injection di Excel | Sel yang diawali `=`, `+`, `-`, `@` diberi tanda kutip |

Selain itu, filter `secureheaders` dan `invalidchars` aktif, dan debug toolbar dimatikan.

## 7. Pengujian

Ada 58 tes PHPUnit (297 assertion) yang berjalan pada database terpisah `db_tiketin_test`. Selain itu, 25 langkah uji alur di browser dengan Playwright menghasilkan gambar di dokumen ini. Semuanya lulus.

![PHPUnit: 58 tes lulus](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/93-terminal-phpunit.png)

| Kelompok tes | Jumlah |
| --- | --- |
| UAT (10 skenario PRD) | 10 |
| Stok dan booking | 11 |
| Webhook | 11 |
| Check-in | 7 |
| Akses dan keamanan | 18 |
| Perintah kedaluwarsa | 1 |

### User Acceptance Test (PRD 12.3)

| No | Skenario | Diharapkan | Hasil | Bukti |
| --- | --- | --- | --- | --- |
| 1 | Customer registrasi | Akun berhasil dibuat | Lulus | Tes `Uat 01`, gambar 06 dan 07 |
| 2 | Customer login | Berhasil masuk dashboard | Lulus | Tes `Uat 02`, gambar 09 |
| 3 | Admin menambah acara | Acara tersimpan | Lulus | Tes `Uat 03`, gambar 33 |
| 4 | Customer memesan tiket | Booking terbentuk | Lulus | Tes `Uat 04`, gambar 11 dan 12 |
| 5 | Customer membayar | Status menjadi Paid setelah verifikasi | Lulus | Tes `Uat 05`, gambar 13, 14, 22, dan 43 |
| 6 | Pembayaran kedaluwarsa | Booking menjadi Expired dan stok dilepas | Lulus | Tes `Uat 06`, gambar 20 dan 92 |
| 7 | Sistem membuat e-ticket | QR Code tersedia | Lulus | Tes `Uat 07`, gambar 16, 17, dan 18 |
| 8 | Petugas scan tiket valid | Check-in berhasil | Lulus | Tes `Uat 08`, gambar 71 dan 75 |
| 9 | Petugas scan tiket yang sudah digunakan | Sistem menolak | Lulus | Tes `Uat 09`, gambar 72 dan 76 |
| 10 | Admin mencetak laporan | PDF berhasil diunduh | Lulus | Tes `Uat 10`, gambar 50, 52, dan 53 |

### Uji tambahan

| No | Skenario | Diharapkan | Hasil | Bukti |
| --- | --- | --- | --- | --- |
| 11 | Dua booking berebut sisa tiket terakhir | Hanya satu berhasil | Lulus | Tes stok, gambar 19 |
| 12 | 8 pembeli serentak (8 proses paralel ke server) rebutan 1 tiket | 1 berhasil, 7 ditolak, stok tidak melebihi kuota | Lulus: 1 dari 8 | Gambar 94 |
| 13 | Pesanan melebihi sisa atau batas per pesanan | Ditolak, stok tidak berubah | Lulus | Tes stok |
| 14 | Constraint database | Stok melebihi kuota ditolak database | Lulus | Tes stok, gambar 95 |
| 15 | Harga dari browser dimanipulasi | Harga di database yang dipakai | Lulus | Tes stok |
| 16 | Webhook tanda tangan salah, kosong, atau tanpa header | Ditolak (401) | Lulus | Tes webhook |
| 17 | Webhook dikirim dua kali dengan event id sama | Diproses sekali, tiket tidak ganda | Lulus | Tes webhook, gambar 44 |
| 18 | Webhook dengan nominal berbeda atau referensi tidak dikenal | Ditolak | Lulus | Tes webhook |
| 19 | Pembayaran setelah batas waktu | Ditolak | Lulus | Tes webhook |
| 20 | Tiket yang sama discan dua kali | Kedua ditolak | Lulus | Tes check-in, gambar 72 |
| 21 | Update check-in atomik | Hanya satu permintaan menang | Lulus | Tes check-in |
| 22 | Tiket acara lain, booking direfund, petugas tidak ditugaskan | Ditolak | Lulus | Tes check-in, gambar 74 |
| 23 | Organizer membuka acara organizer lain | 404 | Lulus | Tes akses, gambar 62 |
| 24 | Customer membuka halaman admin, tamu membuka halaman terlindungi | 403, dialihkan ke login | Lulus | Tes akses, gambar 80 dan 81 |
| 25 | Upload teks berekstensi .png, skrip PHP berkedok gambar, file lebih dari 2 MB | Ditolak | Lulus | Tes akses, gambar 32 |
| 26 | POST tanpa token CSRF | Ditolak | Lulus | Tes akses |
| 27 | Nama acara berisi skrip, pencarian dan login dengan SQL injection | Tampil sebagai teks, hasil tidak rusak, login gagal | Lulus | Tes akses |
| 28 | Login gagal berulang | Dibatasi setelah 5 kali | Lulus | Tes akses |
| 29 | Perintah `tiketin:expire` | Booking kedaluwarsa dan stok dilepas | Lulus | Tes perintah, gambar 92 |
| 30 | Halaman publik di lebar 390 px (HP) dan 768 px (tablet) | Tidak ada geser horizontal | Lulus (diperiksa dengan skrip Playwright) | Gambar 04, 17, 75 |

![Uji 8 pembeli serentak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/94-terminal-uji-paralel.png)

![Daftar rute dan filternya](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-14-tiketin/docs/images/90-terminal-spark-routes.png)

## 8. Pemetaan Kebutuhan PRD

| Kebutuhan | Status | Keterangan |
| --- | --- | --- |
| FR-001, FR-002, FR-003 | Terpenuhi | Registrasi, login, logout |
| FR-004 Lupa dan reset password | Belum | Prioritas Medium dan di luar MVP (PRD 15.1). Butuh pengiriman email |
| FR-005, FR-006, FR-007 | Terpenuhi | Kelola akun, RBAC, aktif atau nonaktif |
| FR-008 sampai FR-017 | Terpenuhi | Acara, poster, kategori, jadwal, lokasi, publikasi, katalog, pencarian dan filter |
| FR-018 sampai FR-025 | Terpenuhi | Kategori tiket, harga, kuota, periode jual, batas beli, sisa tiket, penjualan berhenti saat habis, aktif atau nonaktif |
| FR-026 sampai FR-035 | Terpenuhi | Detail acara, pilih tiket, total otomatis, data pemesan dan peserta, nomor booking, simpan, batas bayar, kedaluwarsa, riwayat |
| FR-036, FR-037 | Terpenuhi | Ringkasan tagihan dan pembuatan transaksi pembayaran |
| FR-038 Integrasi payment gateway | Sebagian | Memakai simulator gateway buatan sendiri yang bekerja seperti gateway sungguhan (callback bertanda tangan). Belum terhubung ke gateway sandbox pihak ketiga |
| FR-039 sampai FR-043 | Terpenuhi | Notifikasi, validasi callback, status otomatis, histori, pembayaran gagal dan kedaluwarsa |
| FR-044 Bukti transaksi | Sebagian | Detail booking Paid dan riwayat pembayaran memuat referensi, metode, nominal, dan waktu. Belum ada halaman bukti khusus yang dicetak |
| FR-045 sampai FR-049, FR-051 | Terpenuhi | E-ticket otomatis, kode unik, QR, tampil di akun, PDF, informasi acara |
| FR-050 Kirim e-ticket lewat email | Belum | Prioritas Medium. Butuh server SMTP |
| FR-052 sampai FR-060 | Terpenuhi | Login petugas, pindai QR, cek keaslian, pembayaran, penggunaan, ubah ke Used, tolak ulang, catat waktu, rekap kehadiran |
| FR-061 sampai FR-067 | Terpenuhi | Tujuh laporan dalam PDF dan Excel |
| FR-068 Dashboard statistik | Terpenuhi | Ringkasan angka dan tiga grafik |
| Refund | Sebagian | Refund dicatat manual oleh admin. Tidak ada pengembalian dana otomatis ke gateway |
| NFR-001 Halaman utama maksimal 3 detik | Terpenuhi | Diukur secara lokal sekitar 0,01 detik. Belum diuji pada server produksi |
| NFR-002 Hash password | Terpenuhi | `password_hash` |
| NFR-003 HTTPS | Sebagian | Pengembangan memakai HTTP. Pengaturan paksa HTTPS tersedia di CodeIgniter dan harus diaktifkan di server produksi |
| NFR-004 CSRF | Terpenuhi | Filter CSRF global, kecuali webhook |
| NFR-005, NFR-006 | Terpenuhi | Validasi di server, perlindungan SQL injection dan XSS |
| NFR-007 Transaksi database | Terpenuhi | Booking, pelunasan, pembatalan, kedaluwarsa, dan refund memakai transaksi |
| NFR-008 Skalabilitas | Sebagian | Kunci baris dan indeks sudah dipakai. Belum diuji dengan beban besar |
| NFR-009, NFR-010, NFR-011 | Terpenuhi | Antarmuka sederhana, diuji di Chromium desktop dan tampilan HP |
| NFR-012 Uptime 99% | Belum | Urusan operasional hosting, di luar lingkup tugas |
| NFR-013 MVC CodeIgniter 4 | Terpenuhi | Controller, Model, View |
| NFR-014 Backup terjadwal | Belum | Urusan operasional, di luar lingkup tugas |
| NFR-015 Audit | Terpenuhi | Tabel `activity_logs` dan `payment_logs` |

## 9. Pembagian Tugas

| Nama | Tanggung Jawab | Kontribusi |
| --- | --- | --- |
| Ida Bagus Gde Dimas Sutha Maha | `<diisi kelompok>` | `<diisi kelompok>` |
| Mayandra Suhaira Frisiandi | `<diisi kelompok>` | `<diisi kelompok>` |
| Hidayah Nur Septiani | `<diisi kelompok>` | `<diisi kelompok>` |

## 10. Catatan Implementasi

**Keputusan yang berbeda dari PRD.** Bila PRD dan permintaan kelompok bertentangan, permintaan kelompok yang dipakai.

- PRD menyarankan Service Layer. Aplikasi ini tidak memakainya. Logika ditulis di controller dan model dengan komentar supaya mudah dibaca.
- PRD memakai warna biru (#123B72 dan #2563EB). Aplikasi ini memakai merah marun, krem, dan emas dengan kesan tiket bioskop.
- PRD menulis metode PUT dan DELETE. Form HTML hanya mendukung GET dan POST, sehingga aksi ubah dan hapus memakai POST.
- Menu "Pengaturan" dan halaman bukti transaksi khusus yang sempat direncanakan tidak dibuat.

**Tafsiran dan tambahan.**

- Daftar kolom tambahan dijelaskan di bagian ERD.
- Hapus acara dan pengguna memakai soft delete agar data transaksi lama tetap utuh. Acara juga dapat diarsipkan.
- Check-in tidak dibatasi tanggal acara, supaya acara dapat diuji kapan saja. Aturan ini mudah ditambahkan bila diperlukan.
- Webhook dibuat idempoten lewat tabel `payment_logs`. Callback yang gagal diproses tetap dicatat, tetapi tidak dianggap sudah diproses.
- Seeder membuat dua booking Pending dan satu booking Expired. Booking Pending dari seeder akan menjadi Expired setelah 15 menit, seperti booking biasa.
- Data contoh dibuat relatif terhadap tanggal hari seeder dijalankan, sehingga acara contoh selalu berada di masa depan.
- Poster contoh dibuat sendiri dengan Pillow (`tiketin/tools/make_posters.py`) dan tidak memakai gambar dari internet. Tanggal sengaja tidak dicetak di poster karena tanggal acara dapat berubah.
- Setelah semua pengujian dijalankan dari database baru, log aplikasi hanya berisi satu baris ERROR `CONSTRAINT chk_stok failed`. Baris itu berasal dari tes yang memang sengaja melanggar constraint stok.
- Kamera pemindai hanya berfungsi di `localhost` atau HTTPS. Pada pengujian otomatis dipakai kamera palsu bawaan Chromium.
- Gambar terminal dibuat dari keluaran perintah yang benar-benar dijalankan (`e2e/terminal/`), lalu dirender menjadi PNG. Gambar isi Excel dirender dari berkas `.xlsx` hasil unduhan.

## 11. Kendala dan Solusi

| Kendala | Solusi |
| --- | --- |
| PHP dan Composer tidak terpasang di komputer pengembang, dan `sudo` meminta kata sandi | Semua perintah PHP dijalankan di container Docker. Server memakai `PHP_CLI_SERVER_WORKERS=4` supaya simulator gateway dapat memanggil webhook di server yang sama |
| Risiko dua pembeli mendapat tiket terakhir | Transaksi dengan `SELECT ... FOR UPDATE`, kunci berurutan, dan constraint CHECK. Dibuktikan dengan uji 8 pembeli paralel (hanya 1 berhasil) |
| Perintah `catat_log` dengan id 0 (aksi sistem) melanggar foreign key | Id 0 diubah menjadi NULL, dan fungsi aman dipakai dari CLI |
| API chillerlan/php-qrcode v6 berbeda dari contoh lama (konstanta tidak ada) | Memakai `QRGdImagePNG::class` dan opsi `outputBase64` |
| Debug toolbar CodeIgniter muncul di halaman | Filter `toolbar` dihapus dari `$required['after']` |
| PDF e-ticket hanya terisi setengah halaman A4 | Ukuran kertas dibuat khusus sebesar kartu tiket, lalu dikecilkan lagi (595,28 x 245 pt) setelah gambar bukti menunjukkan ruang kosong. Dicek tetap satu halaman |
| Tes POST ditolak CSRF dan filter `invalidchars` menolak angka | Helper tes menyuntikkan token CSRF sah dan mengubah semua parameter menjadi string. Metode HTTP juga diubah ke huruf besar untuk menghilangkan peringatan deprecated |
| Query laporan "pendapatan per acara" terlalu berbelit | Ditulis ulang: data diambil sederhana lalu dijumlahkan di PHP |
| Pesan "stok habis" tertukar dengan "tidak dijual" | Dibedakan lewat `status_penjualan`, dibuktikan oleh tes |
| Pemeriksaan semua gambar menemukan grafik dashboard kosong atau setengah tergambar | Penyebabnya screenshot halaman penuh mengubah ukuran jendela sehingga Chart.js menganimasi ulang. Animasi grafik dimatikan |
| Gambar Excel menampilkan warna header di baris kosong | Kesalahan ada di skrip render gambar (nomor baris tergeser satu), bukan di aplikasi. Skrip diperbaiki dan berkas Excel asli diverifikasi |
| Tautan dan kode berwarna biru atau merah muda bawaan Bootstrap tidak serasi dengan tema | Variabel `--bs-link-color-rgb` dan `--bs-code-color` diatur ulang |
| Tampilan HP menempel ke tepi layar | Aturan `.section` menimpa padding bawaan `.container`. Diperbaiki dengan hanya mengatur padding atas dan bawah |
| Daftar "Riwayat terakhir" di halaman check-in tidak bertambah setelah memindai | Ditambahkan fungsi yang menambah baris riwayat setiap kali server membalas |
| Tombol aksi di tabel kategori tiket terpotong | Tombol dipindah ke bawah nama kategori dan kolom tabel dilebarkan |
| Pager bawaan tampil sebagai angka biasa tanpa gaya, bahkan saat hanya satu halaman | Dibuat tampilan pager Bootstrap yang disembunyikan bila halaman kurang dari dua |
| Skrip e2e yang mereset cache ikut menghapus `writable/cache/index.html` yang dilacak git | Skrip diubah supaya tidak menghapus berkas itu |
| Poster contoh yang dipakai sebagai unggahan uji tidak sesuai dengan acaranya | Dibuat poster khusus uji di `e2e/fixtures/` |
