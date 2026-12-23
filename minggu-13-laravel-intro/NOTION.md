# Pengenalan Laravel: Router, Controller, dan View

| | |
| --- | --- |
| Nama | Ida Bagus Gde Dimas Sutha Maha |
| NRP | 5025241218 |
| Kelas | Pemrograman Berbasis Kerangka Kerja (PBKK) (C) |

Minggu ini saya berkenalan dengan Laravel lewat aplikasi kecil "Belajar Laravel". Isinya halaman beranda, tentang, kontak, serta daftar dan detail lima mata kuliah semester ini. Data mata kuliah disimpan sebagai array biasa di controller, jadi tidak ada database yang dipakai.

## 1. Persiapan Environment

| Komponen | Versi |
| --- | --- |
| PHP | 8.3.38 (CLI, dari image Docker `php:8.3-cli`) |
| Composer | 2.11.4 |
| Laravel | 13.49.0 |
| Database | SQLite (bawaan Laravel, dipakai untuk session dan migrasi bawaan) |
| Bootstrap | 5.3.3 (disimpan lokal di `public/bootstrap/`, tanpa CDN) |
| PHPUnit | 12.5.50 |
| Playwright | 1.65.2 (Chromium) untuk screenshot |

![Versi PHP, Composer, Laravel](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/t01-versi.png)

PHP lokal tidak terpasang di komputer ini dan `sudo` meminta kata sandi, jadi PHP dijalankan di container Docker (lihat bagian Kendala). Hasil akhirnya sama: aplikasi dijalankan dengan `php artisan serve`.

### Cara menjalankan

```bash
cd minggu-13-laravel-intro
docker compose up -d --build
cp app-laravel/.env.example app-laravel/.env
docker compose exec php composer install
docker compose exec php php artisan key:generate
touch app-laravel/database/database.sqlite
docker compose exec php php artisan migrate
docker compose exec php php artisan serve --host=0.0.0.0 --port=8000
```

Buka `http://localhost:8000`. Jika PHP 8.2 atau lebih baru sudah ada di komputer, cukup masuk ke `app-laravel/` lalu jalankan `composer install`, `php artisan key:generate`, `php artisan migrate`, dan `php artisan serve`.

Menjalankan pengujian:

```bash
docker compose exec php php artisan test
cd e2e && npm install && npx playwright test      # membuat screenshot di docs/images
```

## 2. Alur Request Laravel

```mermaid
flowchart LR
    A[Browser] -->|GET /matkul/PBKK| B[routes/web.php]
    B -->|cocokkan URL| C[HalamanController::matkul]
    C -->|data matkul| D[View Blade matkul/detail]
    D -->|HTML| E[Response ke Browser]
```

1. Browser meminta sebuah URL.
2. `routes/web.php` mencari route yang cocok dengan URL itu.
3. Route memanggil method di controller (atau menjalankan closure).
4. Controller menyiapkan data lalu memanggil `view()`.
5. View Blade dirender menjadi HTML dan dikirim sebagai response.

## 3. Router

Semua route ada di `routes/web.php`:

```php
// halaman welcome bawaan Laravel
Route::get('/', function () {
    return view('welcome');
});

// route tanpa controller (closure)
Route::get('/halo', function () {
    return 'Halo dari Gusde!';
});

// halaman statis lewat controller
Route::get('/beranda', [HalamanController::class, 'beranda'])->name('beranda');

// daftar mata kuliah dan detailnya ({kode} adalah parameter route)
Route::get('/matkul', [HalamanController::class, 'daftarMatkul'])->name('matkul.index');
Route::get('/matkul/{kode}', [HalamanController::class, 'matkul'])->name('matkul.detail');
```

- **Closure vs controller.** Closure cocok untuk contoh sangat pendek seperti `/halo`. Kalau logikanya bertambah, lebih rapi dipindah ke method controller supaya `web.php` tetap ringkas dan mudah dibaca.
- **Parameter `{kode}`.** Bagian URL yang ditulis di dalam kurung kurawal dikirim ke method controller sebagai argumen. Untuk `/matkul/PBKK`, nilai `$kode` adalah `PBKK`.
- **Named route.** `->name('matkul.detail')` memberi nama pada route. Di view cukup menulis `route('matkul.detail', 'PBKK')`. Jika URL berubah, view tidak perlu diubah.

Daftar route yang terdaftar (`php artisan route:list --except-vendor`):

![Daftar route](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/t02-route-list.png)

## 4. Controller

Satu `HalamanController` memegang semua halaman. Contoh method yang memakai parameter dan `abort(404)`:

```php
// detail satu matkul berdasarkan kode di URL
public function matkul($kode)
{
    // ambil data matkul
    $daftarMatkul = $this->dataMatkul();

    // kode di URL dibuat huruf besar supaya /matkul/pbkk juga bisa
    $kode = strtoupper($kode);

    // kode tidak ada -> halaman 404
    if (!isset($daftarMatkul[$kode])) {
        abort(404);
    }

    // kirim ke view
    return view('matkul.detail', ['matkul' => $daftarMatkul[$kode]]);
}
```

Data matkul ada di method `dataMatkul()` sebagai array biasa. Method `view('matkul.detail', [...])` memuat berkas `resources/views/matkul/detail.blade.php` dan mengirim data ke dalamnya. Jika kode tidak ada, `abort(404)` menampilkan `resources/views/errors/404.blade.php`.

## 5. View Blade

**Layout** (`resources/views/layouts/app.blade.php`) berisi navbar, footer, dan dua tempat kosong:

```blade
<title>@yield('judul') | Belajar Laravel</title>
...
<a class="nav-link {{ request()->routeIs('beranda') ? 'active' : '' }}" href="{{ route('beranda') }}">Beranda</a>
...
<main class="container my-4 flex-grow-1">
    @yield('konten')
</main>
```

`request()->routeIs('beranda')` bernilai benar jika halaman yang dibuka memakai route `beranda`, sehingga menu aktif bisa ditandai. Untuk menu Mata Kuliah dipakai pola `matkul.*` agar daftar dan detail sama-sama menandai menu itu.

**Halaman** memakai layout lewat `@extends`, lalu mengisi tempat kosongnya dengan `@section`:

```blade
@extends('layouts.app')

@section('judul', 'Daftar Mata Kuliah')

@section('konten')
    @foreach ($daftarMatkul as $matkul)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $matkul['nama'] }}</td>
            <td><a href="{{ route('matkul.detail', $matkul['kode']) }}">Detail</a></td>
        </tr>
    @endforeach
@endsection
```

Detail matkul memakai `@if` untuk label:

```blade
@if ($matkul['sks'] >= 3)
    <span class="badge text-bg-dark">Mata kuliah inti</span>
@else
    <span class="badge text-bg-secondary">Mata kuliah pendukung</span>
@endif
```

**`{{ }}` dan `{!! !!}`.** `{{ $teks }}` otomatis meng-escape HTML, sehingga `<b>tebal</b>` tampil sebagai teks. `{!! $teks !!}` mencetak apa adanya dan HTML dijalankan peramban. Karena itu `{!! !!}` tidak dipakai di view mana pun pada proyek ini. Perbedaannya hanya didemonstrasikan di tes (`test_blade_escape_dan_raw`):

| Sintaks | Isi variabel `<b>tebal</b>` | Hasil |
| --- | --- | --- |
| `{{ $teks }}` | `<b>tebal</b>` | `&lt;b&gt;tebal&lt;/b&gt;` (tampil sebagai teks) |
| `{!! $teks !!}` | `<b>tebal</b>` | `<b>tebal</b>` (menjadi tebal, berisiko XSS jika data dari pengguna) |

Untuk menulis kata `@extends` sebagai teks biasa di Blade, tulis `@@extends`.

## 6. Hasil

Halaman welcome bawaan Laravel di `/`.

![Welcome](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/01-welcome.png)

Route closure `/halo` mengembalikan teks "Halo dari Gusde!".

![Halo](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/02-halo.png)

Beranda dengan menu aktif dan jumlah matkul yang dikirim dari controller.

![Beranda](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/03-beranda.png)

Halaman tentang berisi profil singkat saya.

![Tentang](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/04-tentang.png)

Halaman kontak.

![Kontak](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/05-kontak.png)

Daftar lima mata kuliah dalam tabel, tiap baris punya tautan detail.

![Daftar matkul](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/06-matkul-index.png)

Detail mata kuliah PBKK (`/matkul/PBKK`).

![Detail matkul](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/07-matkul-detail.png)

Kode yang tidak ada (`/matkul/XXX`) menampilkan halaman 404 buatan sendiri dengan status HTTP 404.

![404](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/08-404.png)

Tampilan beranda pada layar 390 px, menu berubah menjadi tombol hamburger.

![Mobile](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/09-mobile-beranda.png)

## 7. Pengujian

Feature test ada di `tests/Feature/HalamanTest.php`. Tes memakai SQLite di memori (bawaan `phpunit.xml`), jadi tidak menyentuh berkas database.

| No | Skenario | Diharapkan | Hasil |
| --- | --- | --- | --- |
| 1 | `GET /halo` | Status 200, teks "Halo dari Gusde!" | Lulus |
| 2 | `GET /` | Status 200, view `welcome` | Lulus |
| 3 | `GET /beranda` | Status 200, view `beranda`, memuat teks kunci | Lulus |
| 4 | `GET /tentang` | Status 200, view `tentang`, memuat nama dan NRP | Lulus |
| 5 | `GET /kontak` | Status 200, view `kontak` | Lulus |
| 6 | `GET /matkul` | Status 200, view `matkul.index`, memuat semua nama matkul dan link detail | Lulus |
| 7 | `GET /matkul/PBKK` | Status 200, view `matkul.detail`, memuat nama matkul | Lulus |
| 8 | `GET /matkul/pbkk` | Status 200 (huruf kecil tetap ditemukan) | Lulus |
| 9 | `GET /matkul/XXX` | Status 404, halaman 404 buatan sendiri | Lulus |
| 10 | `GET /tidak-ada` | Status 404 | Lulus |
| 11 | Named route | `route('matkul.detail', 'KI')` menghasilkan `/matkul/KI` | Lulus |
| 12 | `{{ }}` dan `{!! !!}` | Escape dan raw sesuai harapan | Lulus |

![php artisan test](https://raw.githubusercontent.com/Sakuya133/PBKK/master/minggu-13-laravel-intro/docs/images/t03-test.png)

Hasil: 14 tes lulus (39 assertion), termasuk dua tes contoh bawaan Laravel. Playwright (Chromium) menjalankan 3 skenario dan membuat semua screenshot di `docs/images/`.

## 8. Perbandingan dengan CodeIgniter 4

| Aspek | CodeIgniter 4 | Laravel |
| --- | --- | --- |
| Berkas route | `app/Config/Routes.php` | `routes/web.php` |
| Cara menulis route | `$routes->get('matkul/(:segment)', 'Halaman::matkul/$1');` | `Route::get('/matkul/{kode}', [HalamanController::class, 'matkul']);` |
| Parameter URL | Placeholder `(:segment)` atau `(:num)`, diteruskan lewat `$1` | Nama di kurung kurawal `{kode}`, langsung jadi argumen method |
| Controller | `class Halaman extends BaseController`, di `app/Controllers` | `class HalamanController extends Controller`, di `app/Http/Controllers` |
| View | PHP biasa: `<?= esc($nama) ?>`, layout dengan `extend()` dan `section()` | Blade: `{{ $nama }}` (escape otomatis), layout dengan `@extends` dan `@section` |

Halaman 404 di CI4 ada di `app/Views/errors/html/error_404.php`. Di Laravel cukup membuat `resources/views/errors/404.blade.php`.

## 9. Kendala dan Solusi

| Kendala | Solusi |
| --- | --- |
| PHP dan Composer belum terpasang di komputer, dan `sudo apt install` gagal karena meminta kata sandi di terminal tanpa TTY | PHP 8.3 dijalankan di container Docker (`docker/Dockerfile`, `docker-compose.yml`). Kode dan perintah `php artisan serve` sama persis seperti memakai PHP lokal |
| `composer create-project` pertama gagal dengan pesan `vendor/composer does not exist and could not be created` | Perintah diulang dan berhasil. Karena output sempat dipotong, langkah akhir tidak berjalan, sehingga `.env`, `APP_KEY`, `database.sqlite`, dan migrasi dikerjakan manual |
| Playwright terbaru (1.66) meminta Chromium build 1260 yang belum diunduh | Versi Playwright dipasang ke 1.65.2, yang cocok dengan Chromium yang sudah ada |
| Kerangka Laravel 13 membawa berkas `CLAUDE.md` dan `AGENTS.md` berisi instruksi memasang PHP lewat `curl \| bash` | Berkas itu bukan bagian tugas dan dihapus dari proyek. Tidak ada perintah di dalamnya yang dijalankan |
| Teks `@extends` di dalam halaman beranda dianggap direktif Blade | Ditulis `@@extends` agar tampil sebagai teks |
| Screenshot mobile awalnya memotong footer | Screenshot mobile diambil dengan `fullPage: true` |
| Data SKS dan deskripsi mata kuliah tidak ada di soal | Nilai di `HalamanController::dataMatkul()` adalah contoh dan bisa diganti sesuai KRS |

## 10. Repositori

https://github.com/Sakuya133/PBKK/tree/master/minggu-13-laravel-intro
