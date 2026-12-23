<?php

use App\Http\Controllers\HalamanController;
use Illuminate\Support\Facades\Route;

// halaman welcome bawaan Laravel
Route::get('/', function () {
    return view('welcome');
});

// route tanpa controller (closure)
Route::get('/halo', function () {
    return 'Halo dari Gusde!';
});

// halaman statis lewat controller
Route::get('/beranda', [HalamanController::class, 'beranda'])->name('beranda');
Route::get('/tentang', [HalamanController::class, 'tentang'])->name('tentang');
Route::get('/kontak', [HalamanController::class, 'kontak'])->name('kontak');

// daftar mata kuliah dan detailnya ({kode} adalah parameter route)
Route::get('/matkul', [HalamanController::class, 'daftarMatkul'])->name('matkul.index');
Route::get('/matkul/{kode}', [HalamanController::class, 'matkul'])->name('matkul.detail');
