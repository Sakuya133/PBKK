<?php

namespace App\Http\Controllers;

class HalamanController extends Controller
{
    // data mata kuliah semester ini (array biasa, tanpa database)
    private function dataMatkul()
    {
        return [
            'PBKK' => [
                'kode' => 'PBKK',
                'nama' => 'Pemrograman Berbasis Kerangka Kerja',
                'sks' => 3,
                'deskripsi' => 'Membangun aplikasi web memakai framework: routing, controller, view, dan database.',
            ],
            'KI' => [
                'kode' => 'KI',
                'nama' => 'Keamanan Informasi',
                'sks' => 3,
                'deskripsi' => 'Dasar keamanan informasi: kriptografi, autentikasi, dan ancaman pada sistem.',
            ],
            'RSBP' => [
                'kode' => 'RSBP',
                'nama' => 'Rekayasa Sistem Berbasis Pengetahuan',
                'sks' => 3,
                'deskripsi' => 'Merancang sistem yang memakai pengetahuan untuk mengambil keputusan.',
            ],
            'GRAFKOM' => [
                'kode' => 'GRAFKOM',
                'nama' => 'Grafika Komputer',
                'sks' => 3,
                'deskripsi' => 'Dasar pembuatan gambar oleh komputer: transformasi, rendering, dan pencahayaan.',
            ],
            'ROBOTIKA' => [
                'kode' => 'ROBOTIKA',
                'nama' => 'Robotika',
                'sks' => 3,
                'deskripsi' => 'Dasar robot: sensor, aktuator, kinematika, dan kendali.',
            ],
        ];
    }

    // halaman beranda
    public function beranda()
    {
        // kirim jumlah matkul ke view
        $jumlahMatkul = count($this->dataMatkul());

        return view('beranda', ['jumlahMatkul' => $jumlahMatkul]);
    }

    // halaman tentang saya
    public function tentang()
    {
        // data profil
        $profil = [
            'nama' => 'Ida Bagus Gde Dimas Sutha Maha',
            'nrp' => '5025241218',
            'kampus' => 'Teknik Informatika, Institut Teknologi Sepuluh Nopember (ITS)',
            'minat' => 'Keamanan siber',
        ];

        return view('tentang', ['profil' => $profil]);
    }

    // halaman kontak
    public function kontak()
    {
        return view('kontak');
    }

    // daftar semua matkul
    public function daftarMatkul()
    {
        // ambil data matkul
        $daftarMatkul = $this->dataMatkul();

        // kirim ke view
        return view('matkul.index', ['daftarMatkul' => $daftarMatkul]);
    }

    // detail satu matkul berdasarkan kode di URL
    public function matkul($kode)
    {
        // ambil data matkul
        $daftarMatkul = $this->dataMatkul();

        // kode di URL dibuat huruf besar supaya /matkul/pbkk juga bisa
        $kode = strtoupper($kode);

        // kode tidak ada -> halaman 404
        if (!isset($daftarMatkul[$kode])) {
            abort(404);
        }

        // kirim ke view
        return view('matkul.detail', ['matkul' => $daftarMatkul[$kode]]);
    }
}
