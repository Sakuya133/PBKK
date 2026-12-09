<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Data profil untuk halaman publik. Semua teks portofolio disimpan di sini
 * sehingga view tidak berisi data tertanam.
 */
$config['profil'] = array(
    'nama'     => 'Ida Bagus Gde Dimas Sutha Maha',
    'panggilan'=> 'Dimas',
    'nrp'      => '5025241218',
    'kampus'   => 'Institut Teknologi Sepuluh Nopember (ITS)',
    'prodi'    => 'Teknik Informatika',
    'tagline'  => 'Mahasiswa Teknik Informatika yang tertarik pada keamanan siber, kriptografi, dan steganalisis.',
    'github'   => 'https://github.com/Sakuya133',
    'repo'     => 'https://github.com/Sakuya133/PBKK',
    'cve'      => array(
        'id'        => 'CVE-2026-26007',
        'ringkasan' => 'Temuan kerentanan yang tercatat dengan nomor CVE-2026-26007.',
    ),
    'bio' => array(
        'Saya mahasiswa Teknik Informatika di ITS dengan NRP 5025241218.',
        'Saya belajar bagaimana sistem bisa diserang agar bisa membangun sistem yang lebih aman.',
        'Situs ini adalah tugas Latihan 1 mata kuliah PBKK dengan CodeIgniter 3.',
    ),
    'minat' => array(
        'keamanan-siber' => array(
            'judul'     => 'Keamanan Siber',
            'ringkasan' => 'Memahami celah pada aplikasi dan jaringan, lalu menutupnya.',
            'isi'       => array(
                'Keamanan siber mencakup cara menemukan, menilai, dan memperbaiki kelemahan sistem.',
                'Dalam proyek web seperti ini, saya menerapkan perlindungan CSRF, hashing password, escaping output, dan pembatasan akses berbasis peran.',
            ),
        ),
        'kriptografi' => array(
            'judul'     => 'Kriptografi',
            'ringkasan' => 'Cara menjaga kerahasiaan dan keaslian data dengan matematika.',
            'isi'       => array(
                'Kriptografi menjadi dasar penyimpanan password, tanda tangan digital, dan komunikasi aman.',
                'Pada situs ini password disimpan dengan algoritma bcrypt melalui password_hash.',
            ),
        ),
        'steganalisis' => array(
            'judul'     => 'Steganalisis',
            'ringkasan' => 'Mendeteksi pesan yang disembunyikan di dalam media seperti gambar.',
            'isi'       => array(
                'Steganalisis adalah kebalikan dari steganografi: mencari bukti bahwa sebuah berkas membawa data tersembunyi.',
                'Minat ini terkait dengan validasi upload gambar, karena berkas gambar bisa dipakai untuk menyelundupkan isi lain.',
            ),
        ),
    ),
    'pendidikan' => array(
        array('tahun' => '2024 - sekarang', 'judul' => 'S1 Teknik Informatika', 'tempat' => 'Institut Teknologi Sepuluh Nopember'),
    ),
);

$config['daftar_prodi'] = array(
    'Teknik Informatika', 'Sistem Informasi', 'Teknik Komputer', 'Teknik Elektro',
);
