<?php defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'katalog';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Publik
$route['katalog']            = 'katalog/index';
$route['kategori/(:any)']    = 'katalog/index/$1';
$route['produk/(:any)']      = 'katalog/detail/$1';

// Akun
$route['login']    = 'auth/login';
$route['register'] = 'auth/register';
$route['logout']   = 'auth/logout';

// Keranjang dan checkout
$route['keranjang']                = 'keranjang/index';
$route['keranjang/tambah']         = 'keranjang/tambah';
$route['keranjang/ubah']           = 'keranjang/ubah';
$route['keranjang/hapus/(:num)']   = 'keranjang/hapus/$1';
$route['checkout']                 = 'checkout/index';
$route['checkout/proses']          = 'checkout/proses';

// Pesanan pelanggan
$route['pesanan']                       = 'pesanan/index';
$route['pesanan/(:num)']                = 'pesanan/detail/$1';
$route['pesanan/(:num)/bukti']          = 'pesanan/bukti/$1';
$route['pesanan/(:num)/lihat-bukti']    = 'pesanan/lihat_bukti/$1';
$route['pesanan/(:num)/batal']          = 'pesanan/batal/$1';

// Admin
$route['admin']                          = 'admin/dashboard';
$route['admin/produk']                   = 'admin/kelola_produk/index';
$route['admin/produk/tambah']            = 'admin/kelola_produk/tambah';
$route['admin/produk/(:num)/edit']       = 'admin/kelola_produk/edit/$1';
$route['admin/produk/(:num)/hapus']      = 'admin/kelola_produk/hapus/$1';
$route['admin/kategori']                 = 'admin/kelola_kategori/index';
$route['admin/kategori/tambah']          = 'admin/kelola_kategori/tambah';
$route['admin/kategori/(:num)/edit']     = 'admin/kelola_kategori/edit/$1';
$route['admin/kategori/(:num)/hapus']    = 'admin/kelola_kategori/hapus/$1';
$route['admin/pesanan']                  = 'admin/kelola_pesanan/index';
$route['admin/pesanan/(:num)']           = 'admin/kelola_pesanan/detail/$1';
$route['admin/pesanan/(:num)/status']    = 'admin/kelola_pesanan/status/$1';
$route['admin/pesanan/(:num)/bukti']    = 'admin/kelola_pesanan/bukti/$1';
$route['admin/laporan']                  = 'admin/laporan/index';
