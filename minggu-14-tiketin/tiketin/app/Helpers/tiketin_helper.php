<?php

// fungsi kecil yang dipakai berulang di banyak halaman

use CodeIgniter\Exceptions\PageNotFoundException;

// format rupiah: 505000 -> Rp505.000
function rupiah($angka)
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

// format tanggal Indonesia: 2027-05-12 -> Rabu, 12 Mei 2027
function tgl_id($tanggal, $denganHari = true)
{
    if (empty($tanggal)) {
        return '-';
    }
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $waktu = strtotime($tanggal);
    $teks  = date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
    if ($denganHari) {
        $teks = $hari[(int) date('w', $waktu)] . ', ' . $teks;
    }

    return $teks;
}

// tanggal dan jam: 12 Mei 2027 14:30
function tgl_jam($waktu)
{
    return empty($waktu) ? '-' : tgl_id($waktu, false) . ' ' . date('H:i', strtotime($waktu));
}

// ---------- sesi dan peran ----------

function sudah_login()
{
    return session()->get('logged_in') === true;
}

function user_id()
{
    return (int) session()->get('user_id');
}

// nama peran yang sedang login: admin, organizer, officer, customer
function peran()
{
    return (string) session()->get('role');
}

function punya_peran(array $daftar)
{
    return in_array(peran(), $daftar, true);
}

// tujuan setelah login sesuai peran
function halaman_awal($role)
{
    if ($role === 'admin' || $role === 'organizer') {
        return site_url('admin/dashboard');
    }
    if ($role === 'officer') {
        return site_url('officer/checkin');
    }

    return site_url('customer/dashboard');
}

// ---------- log aktivitas (NFR-015) ----------

function catat_log($aktivitas, $keterangan = '', $idUser = null)
{
    // idUser 0 berarti aksi sistem (webhook, perintah spark), disimpan sebagai NULL
    if ($idUser === null && ! is_cli() && sudah_login()) {
        $idUser = user_id();
    }
    db_connect()->table('activity_logs')->insert([
        'user_id'     => $idUser ?: null,
        'activity'    => $aktivitas,
        'description' => mb_substr($keterangan, 0, 255),
        'ip_address'  => is_cli() ? '127.0.0.1' : service('request')->getIPAddress(),
        'created_at'  => date('Y-m-d H:i:s'),
    ]);
}

// ---------- tampilan ----------

// label status berwarna
function badge_status($status)
{
    $peta = [
        'pending'   => ['warning', 'Pending'],
        'paid'      => ['success', 'Paid'],
        'expired'   => ['secondary', 'Expired'],
        'cancelled' => ['dark', 'Cancelled'],
        'refunded'  => ['info', 'Refunded'],
        'failed'    => ['danger', 'Failed'],
        'valid'     => ['success', 'Valid'],
        'used'      => ['secondary', 'Used'],
        'draft'     => ['warning', 'Draft'],
        'published' => ['success', 'Published'],
        'archived'  => ['secondary', 'Archived'],
        'active'    => ['success', 'Aktif'],
        'inactive'  => ['secondary', 'Nonaktif'],
        'success'   => ['success', 'Berhasil'],
        'rejected'  => ['danger', 'Ditolak'],
    ];
    [$warna, $label] = $peta[$status] ?? ['secondary', ucfirst((string) $status)];

    return '<span class="badge text-bg-' . $warna . '">' . esc($label) . '</span>';
}

// alamat gambar poster (poster kosong memakai gambar bawaan)
function poster_url($nama)
{
    if (empty($nama)) {
        return base_url('assets/img/poster-kosong.svg');
    }

    return base_url('uploads/posters/' . $nama);
}

// ---------- stok ----------

// Available = Quota - Reserved Qty - Sold Qty (PRD 8.4)
function stok_tersedia($tiket)
{
    return (int) $tiket['quota'] - (int) $tiket['reserved_qty'] - (int) $tiket['sold_qty'];
}

// status penjualan satu kategori tiket: dijual, habis, belum, tutup, nonaktif
function status_penjualan($tiket)
{
    $sekarang = date('Y-m-d H:i:s');
    if ($tiket['status'] !== 'active') {
        return 'nonaktif';
    }
    if ($sekarang < $tiket['sale_start']) {
        return 'belum';
    }
    if ($sekarang > $tiket['sale_end']) {
        return 'tutup';
    }
    if (stok_tersedia($tiket) <= 0) {
        return 'habis';
    }

    return 'dijual';
}

// ---------- kode acak ----------

function kode_booking()
{
    return 'BK' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
}

function kode_tiket()
{
    return 'TKT-' . strtoupper(bin2hex(random_bytes(5)));
}

function referensi_bayar()
{
    return 'PAY-' . strtoupper(bin2hex(random_bytes(6)));
}

// token untuk QR code: acak, 32 karakter heksadesimal
function token_qr()
{
    return bin2hex(random_bytes(16));
}

// ---------- QR code ----------

// gambar QR sebagai data URI PNG (bisa langsung dipakai di <img src>)
function qr_gambar($teks)
{
    // QR Code PNG sebagai data URI, siap dipasang di <img src="...">
    $opsi = new \chillerlan\QRCode\QROptions([
        'outputInterface' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
        'scale'           => 6,
        'outputBase64'    => true,
        'quietzoneSize'   => 2,
    ]);

    return (new \chillerlan\QRCode\QRCode($opsi))->render($teks);
}

// ---------- kepemilikan data ----------

// ambil acara, organizer hanya boleh acara miliknya, acara orang lain dianggap tidak ada (404)
function ambil_event($idEvent)
{
    $model = new \App\Models\EventModel();
    $event = $model->find((int) $idEvent);
    if ($event === null) {
        throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
    }
    if (peran() === 'organizer' && (int) $event['organizer_id'] !== user_id()) {
        throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
    }

    return $event;
}

// daftar id acara yang boleh dilihat peran sekarang (null = semua acara)
function event_boleh_diakses()
{
    $db = db_connect();
    if (peran() === 'admin') {
        return null;
    }
    if (peran() === 'organizer') {
        $baris = $db->table('events')->select('id')->where('organizer_id', user_id())->where('deleted_at', null)->get()->getResultArray();
    } else {
        $baris = $db->table('event_officers')->select('event_id AS id')->where('officer_id', user_id())->get()->getResultArray();
    }

    return array_map('intval', array_column($baris, 'id'));
}

// ---------- unggah poster (FR-011) ----------

// hasilnya [true, namaBerkas] atau [false, pesanError]
function simpan_poster($berkas)
{
    $maks = config('Tiketin')->maxPosterBytes;

    // cek unggahan valid dan ukuran
    if (! $berkas->isValid()) {
        return [false, 'Unggahan poster gagal. Coba lagi.'];
    }
    if ($berkas->getSize() > $maks) {
        return [false, 'Ukuran poster maksimal 2 MB.'];
    }

    // cek tipe dari ISI berkas, bukan dari nama atau tipe kiriman browser
    $jalur = $berkas->getTempName();
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($jalur);
    $peta  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (! isset($peta[$mime])) {
        return [false, 'Poster harus berupa gambar JPG, PNG, atau WEBP.'];
    }
    $info = @getimagesize($jalur);
    if ($info === false || $info[0] * $info[1] > 40000000) {
        return [false, 'Berkas poster bukan gambar yang valid.'];
    }

    // baca gambar dengan GD
    if ($mime === 'image/jpeg') {
        $gambar = @imagecreatefromjpeg($jalur);
    } elseif ($mime === 'image/png') {
        $gambar = @imagecreatefrompng($jalur);
    } else {
        $gambar = @imagecreatefromwebp($jalur);
    }
    if (! $gambar) {
        return [false, 'Berkas poster rusak atau tidak bisa dibaca.'];
    }

    // kecilkan bila lebih lebar dari 1400 px
    $lebar = imagesx($gambar);
    if ($lebar > 1400) {
        $gambar = imagescale($gambar, 1400);
    }

    // simpan ulang (re-encode) dengan nama acak, metadata EXIF ikut hilang
    $folder = FCPATH . 'uploads/posters/';
    if (! is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    $nama = bin2hex(random_bytes(12)) . '.' . $peta[$mime];
    if ($mime === 'image/jpeg') {
        imagejpeg($gambar, $folder . $nama, 88);
    } elseif ($mime === 'image/png') {
        imagepng($gambar, $folder . $nama, 6);
    } else {
        imagewebp($gambar, $folder . $nama, 85);
    }
    imagedestroy($gambar);

    return [true, $nama];
}

function hapus_poster($nama)
{
    if (! empty($nama) && strpos($nama, 'seed-') !== 0) {
        @unlink(FCPATH . 'uploads/posters/' . basename($nama));
    }
}

// beri kelas 'active' pada menu yang alamatnya diawali $awalan
function menu_aktif($awalan)
{
    $uri = trim(uri_string(), '/');
    if ($awalan === '') {
        return $uri === '' ? 'active' : '';
    }

    return strpos($uri, $awalan) === 0 ? 'active' : '';
}

// slug unik untuk acara: nama-acara, bila sudah ada jadi nama-acara-2, nama-acara-3, dst.
function slug_unik($nama, $idAbaikan = 0)
{
    $dasar = url_title($nama, '-', true);
    if ($dasar === '') {
        $dasar = 'acara';
    }
    $dasar = mb_substr($dasar, 0, 170);
    $slug  = $dasar;
    $urut  = 2;
    // hitung juga acara yang sudah dihapus, karena kolom slug bersifat UNIQUE
    while (db_connect()->table('events')->where('slug', $slug)->where('id !=', (int) $idAbaikan)->countAllResults() > 0) {
        $slug = $dasar . '-' . $urut;
        $urut++;
    }

    return $slug;
}

// batasi query ke acara yang boleh dilihat: admin semua, organizer hanya acaranya sendiri
function batasi_event($builder, $kolom)
{
    $ids = event_boleh_diakses();
    if ($ids !== null) {
        $builder->whereIn($kolom, $ids ?: [0]);
    }

    return $builder;
}
