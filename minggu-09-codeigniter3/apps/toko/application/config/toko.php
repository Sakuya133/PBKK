<?php defined('BASEPATH') OR exit('No direct script access allowed');

$config['nama_toko'] = 'Kios Komponen';

// Kurir sederhana dengan ongkir tetap
$config['kurir'] = array(
    'JNE Reguler' => 15000,
    'J&T Express' => 18000,
    'SiCepat Reg' => 12000,
);
$config['metode_bayar'] = array('transfer' => 'Transfer bank', 'cod' => 'Bayar di tempat (COD)');
$config['rekening'] = 'BCA 000-000-0000 a.n. Kios Komponen (contoh, bukan rekening nyata)';

// Alur status pesanan: status asal => status tujuan yang diizinkan
$config['alur_status'] = array(
    'Menunggu Pembayaran' => array('Diproses', 'Dibatalkan'),
    'Diproses'            => array('Dikirim', 'Dibatalkan'),
    'Dikirim'             => array('Selesai'),
    'Selesai'             => array(),
    'Dibatalkan'          => array(),
);
$config['status_hitung_omzet'] = array('Diproses', 'Dikirim', 'Selesai');
