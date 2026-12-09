<?php

/**
 * Helper ShopEase: fungsi kecil yang dipakai di banyak view.
 * Dimuat otomatis oleh BaseController.
 */

if (! function_exists('rupiah')) {
    /** 125000 menjadi "Rp 125.000". */
    function rupiah(float|int|string|null $angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}

if (! function_exists('menu_active')) {
    /**
     * Mengembalikan "active" bila URI saat ini cocok dengan segmen pertama.
     * Contoh: menu_active('katalog'), menu_active('') untuk beranda.
     */
    function menu_active(string $segmen): string
    {
        $pertama = service('request')->getUri()->getSegment(1);

        return $pertama === $segmen ? 'active' : '';
    }
}

if (! function_exists('product_image')) {
    /** URL gambar produk; memakai gambar cadangan bila berkas tidak ada. */
    function product_image(?string $berkas): string
    {
        $berkas = $berkas ?: '';
        if ($berkas !== '' && is_file(FCPATH . 'uploads/products/' . $berkas)) {
            return base_url('uploads/products/' . $berkas);
        }

        return base_url('uploads/products/placeholder.svg');
    }
}

if (! function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        return base_url('assets/' . ltrim($path, '/'));
    }
}
