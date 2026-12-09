<?php defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'welcome';
$route['404_override']       = '';
$route['translate_uri_dashes'] = FALSE;

// Halaman publik (Latihan 1 sub 2)
$route['tentang']       = 'halaman/tentang';
$route['kontak']        = 'halaman/kontak';
$route['minat/(:any)']  = 'halaman/minat/$1';      // route dengan parameter

// Autentikasi (sub 7)
$route['login']  = 'auth/login';
$route['logout'] = 'auth/logout';

// Area admin
$route['admin']                          = 'admin/dashboard';
$route['admin/mahasiswa']                = 'admin/mahasiswa/index';
$route['admin/mahasiswa/tambah']         = 'admin/mahasiswa/tambah';
$route['admin/mahasiswa/(:num)']         = 'admin/mahasiswa/detail/$1';
$route['admin/mahasiswa/(:num)/edit']    = 'admin/mahasiswa/edit/$1';
$route['admin/mahasiswa/(:num)/hapus']   = 'admin/mahasiswa/hapus/$1';
$route['admin/users']                    = 'admin/users/index';
$route['admin/users/tambah']             = 'admin/users/tambah';
$route['admin/users/(:num)/edit']        = 'admin/users/edit/$1';
$route['admin/users/(:num)/hapus']       = 'admin/users/hapus/$1';
