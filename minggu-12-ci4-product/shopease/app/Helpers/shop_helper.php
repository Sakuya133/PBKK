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
    /**
     * URL gambar produk. Memakai thumbnail (`thumb_` + nama berkas) bila ada dan $thumb true,
     * lalu berkas asli, lalu gambar cadangan.
     */
    function product_image(?string $berkas, bool $thumb = true): string
    {
        $berkas = basename((string) $berkas);
        if ($berkas !== '' && $thumb && is_file(FCPATH . 'uploads/products/thumb_' . $berkas)) {
            return base_url('uploads/products/thumb_' . $berkas);
        }
        if ($berkas !== '' && is_file(FCPATH . 'uploads/products/' . $berkas)) {
            return base_url('uploads/products/' . $berkas);
        }

        return base_url('assets/img/placeholder.svg');
    }
}

if (! function_exists('status_badge')) {
    /** Badge status produk: "Tersedia" atau "Tidak Tersedia". */
    function status_badge(string $status): string
    {
        return $status === 'tersedia'
            ? '<span class="badge badge-status badge-ok">Tersedia</span>'
            : '<span class="badge badge-status badge-off">Tidak Tersedia</span>';
    }
}

if (! function_exists('stock_badge')) {
    /** Label stok: Habis (0), Stok terbatas (1 sampai 5), atau angka biasa. */
    function stock_badge(int $stok): string
    {
        if ($stok === 0) {
            return '<span class="badge badge-stock badge-out">Habis</span>';
        }
        if ($stok <= 5) {
            return '<span class="badge badge-stock badge-low">Stok ' . $stok . '</span>';
        }

        return '<span class="text-muted">' . $stok . '</span>';
    }
}

if (! function_exists('field_error')) {
    /** Pesan galat satu field dari flash "errors" (hasil validasi). */
    function field_error(string $field): string
    {
        $errors = flash_errors();

        return isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . esc($errors[$field]) . '</div>' : '';
    }
}

if (! function_exists('flash_errors')) {
    /** @return array<string,string> semua galat validasi dari flash "errors". */
    function flash_errors(): array
    {
        $e = session()->getFlashdata('errors');

        return is_array($e) ? $e : [];
    }
}

if (! function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        return base_url('assets/' . ltrim($path, '/'));
    }
}
