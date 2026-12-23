<?php

namespace App\Controllers;

/**
 * Halaman "Segera hadir" untuk fitur yang dikerjakan pada praktikum berikutnya.
 * Filter auth akan dipasang pada route group admin dan akun saat praktikum autentikasi.
 */
class PlaceholderController extends BaseController
{
    public function cart(): string
    {
        return view('placeholder/soon', [
            'judul' => 'Keranjang belanja',
            'isi'   => 'Keranjang belanja akan tersedia pada praktikum berikutnya.',
        ]);
    }
}
