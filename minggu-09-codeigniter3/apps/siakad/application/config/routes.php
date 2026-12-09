<?php defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'dashboard';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

$route['login']  = 'auth/login';
$route['logout'] = 'auth/logout';

// Master data (admin)
$route['admin/(prodi|mahasiswa|dosen|matkul|kelas|periode)']              = 'admin/$1/index';
$route['admin/(prodi|mahasiswa|dosen|matkul|kelas|periode)/tambah']       = 'admin/$1/tambah';
$route['admin/(prodi|mahasiswa|dosen|matkul|kelas|periode)/(:num)/edit']  = 'admin/$1/edit/$2';
$route['admin/(prodi|mahasiswa|dosen|matkul|kelas|periode)/(:num)/hapus'] = 'admin/$1/hapus/$2';

// Mahasiswa
$route['krs']                 = 'krs/index';
$route['krs/tambah']          = 'krs/tambah';
$route['krs/ajukan']          = 'krs/ajukan';
$route['krs/(:num)/hapus']    = 'krs/hapus/$1';
$route['khs']                 = 'khs/index';
$route['transkrip']           = 'transkrip/index';

// Dosen
$route['kelas-saya']                 = 'pengampu/index';
$route['kelas-saya/(:num)']          = 'pengampu/peserta/$1';
$route['kelas-saya/(:num)/nilai']    = 'pengampu/simpan_nilai/$1';
$route['perwalian']                  = 'perwalian/index';
$route['perwalian/(:num)']           = 'perwalian/lihat/$1';
$route['perwalian/(:num)/(setujui|tolak)'] = 'perwalian/putuskan/$1/$2';
