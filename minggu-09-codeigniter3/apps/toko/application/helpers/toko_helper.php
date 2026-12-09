<?php defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('rupiah')) {
    function rupiah($n) { return 'Rp ' . number_format((float) $n, 0, ',', '.'); }
}

if (!function_exists('produk_img')) {
    /** Gambar produk: hasil upload admin bila ada, selain itu gambar seed bawaan. */
    function produk_img($gambar)
    {
        if ($gambar && is_file(FCPATH . 'uploads/produk/' . $gambar)) {
            return base_url('uploads/produk/' . $gambar);
        }
        if ($gambar && is_file(FCPATH . 'assets/img/seed/' . $gambar)) {
            return base_url('assets/img/seed/' . $gambar);
        }
        return base_url('assets/img/seed/placeholder.png');
    }
}

if (!function_exists('badge_status')) {
    function badge_status($status)
    {
        $kelas = array('Menunggu Pembayaran' => 'warning text-dark', 'Diproses' => 'info text-dark', 'Dikirim' => 'primary',
            'Selesai' => 'success', 'Dibatalkan' => 'secondary');
        return '<span class="badge bg-' . (isset($kelas[$status]) ? $kelas[$status] : 'secondary') . '">' . html_escape($status) . '</span>';
    }
}

if (!function_exists('bulan_indonesia')) {
    /** "2026-08" menjadi "Agustus 2026". */
    function bulan_indonesia($ym)
    {
        $nama = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
        list($y, $m) = explode('-', $ym);
        return $nama[(int) $m] . ' ' . $y;
    }
}
