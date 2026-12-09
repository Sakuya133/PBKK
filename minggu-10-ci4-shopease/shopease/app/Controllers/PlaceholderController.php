<?php

namespace App\Controllers;

/**
 * Halaman "Segera hadir" untuk fitur yang dikerjakan pada praktikum berikutnya.
 * Filter auth akan dipasang pada route group admin dan akun saat praktikum autentikasi.
 */
class PlaceholderController extends BaseController
{
    public function admin(): string
    {
        return view('placeholder/soon', [
            'judul' => 'Panel admin',
            'isi'   => 'Pengelolaan produk dan pesanan akan tersedia setelah praktikum autentikasi.',
        ]);
    }

    public function account(): string
    {
        return view('placeholder/soon', [
            'judul' => 'Akun dan keranjang',
            'isi'   => 'Masuk, daftar, dan keranjang belanja akan tersedia pada praktikum berikutnya.',
        ]);
    }
}
