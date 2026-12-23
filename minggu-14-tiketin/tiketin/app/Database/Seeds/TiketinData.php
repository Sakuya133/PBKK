<?php

namespace App\Database\Seeds;

// data contoh fiktif untuk demo TIKETIN (tanpa data pribadi nyata)
class TiketinData
{
    public const PASSWORDS = [
        'admin'     => 'Admin12345',
        'organizer' => 'Organizer12345',
        'officer'   => 'Officer12345',
        'customer'  => 'Customer12345',
    ];

    // [peran, nama, email, telepon]
    public static function users(): array
    {
        return [
            ['admin', 'Admin TIKETIN', 'admin@tiketin.test', '081200000001'],
            ['organizer', 'Gelora Nusantara Event', 'organizer1@tiketin.test', '081200000011'],
            ['organizer', 'Cakrawala Kreasi', 'organizer2@tiketin.test', '081200000012'],
            ['officer', 'Petugas Satu', 'officer1@tiketin.test', '081200000021'],
            ['officer', 'Petugas Dua', 'officer2@tiketin.test', '081200000022'],
            ['customer', 'Dewi Lestari Putri', 'customer1@tiketin.test', '081200000031'],
            ['customer', 'Raka Mahendra', 'customer2@tiketin.test', '081200000032'],
            ['customer', 'Sinta Maharani', 'customer3@tiketin.test', '081200000033'],
        ];
    }

    // [nama, deskripsi]
    public static function eventCategories(): array
    {
        return [
            ['Seminar dan Workshop', 'Seminar, pelatihan, dan workshop'],
            ['Konser dan Pertunjukan', 'Konser musik, teater, dan pertunjukan seni'],
            ['Pendidikan', 'Kegiatan pendidikan dan pengembangan karier'],
            ['Festival dan Pameran', 'Festival, bazar, dan pameran'],
            ['Komunitas', 'Kegiatan komunitas dan olahraga santai'],
        ];
    }

    /**
     * Acara contoh. Tiap tiket: [nama, harga, kuota, maks per pesanan, mulai jual (hari dari sekarang), selesai jual (hari dari sekarang, null = akhir hari acara)]
     * Kunci: slug, nama, kategori (indeks), organizer (email), hari (dari sekarang), mulai, selesai, tempat, alamat, kota, status, deskripsi, tiket, petugas
     */
    public static function events(): array
    {
        return [
            [
                'slug' => 'seminar-keamanan-siber-nusantara-2027', 'nama' => 'Seminar Keamanan Siber Nusantara 2027', 'kategori' => 0,
                'organizer' => 'organizer1@tiketin.test', 'hari' => 7, 'mulai' => '09:00', 'selesai' => '16:00',
                'tempat' => 'Aula Cendekia', 'alamat' => 'Jl. Pahlawan Raya No. 12, Surabaya', 'kota' => 'Surabaya', 'status' => 'published',
                'deskripsi' => "Seminar sehari tentang praktik keamanan siber untuk mahasiswa dan praktisi. Materi mencakup keamanan aplikasi web, dasar forensik digital, dan simulasi serangan yang aman.\n\nPeserta mendapat sertifikat kehadiran dan modul digital.",
                'tiket' => [['Early Bird', 75000, 20, 4, -20, -2], ['Regular', 125000, 150, 5, -10, null], ['VIP', 250000, 30, 4, -10, null]],
                'petugas' => ['officer1@tiketin.test'],
            ],
            [
                'slug' => 'konser-senja-di-pantai', 'nama' => 'Konser Senja di Pantai', 'kategori' => 1,
                'organizer' => 'organizer1@tiketin.test', 'hari' => 14, 'mulai' => '16:00', 'selesai' => '22:00',
                'tempat' => 'Lapangan Pesisir Sanur', 'alamat' => 'Jl. Danau Tamblingan, Sanur, Denpasar', 'kota' => 'Denpasar', 'status' => 'published',
                'deskripsi' => "Konser musik di tepi pantai dengan sembilan penampil dari berbagai kota. Gerbang dibuka pukul 15.00.\n\nPenonton dilarang membawa minuman beralkohol dan benda tajam.",
                'tiket' => [['Festival', 180000, 400, 6, -14, null], ['VIP', 450000, 10, 5, -14, null]],
                'petugas' => ['officer1@tiketin.test', 'officer2@tiketin.test'],
            ],
            [
                'slug' => 'workshop-ui-ux-untuk-pemula', 'nama' => 'Workshop UI/UX untuk Pemula', 'kategori' => 0,
                'organizer' => 'organizer2@tiketin.test', 'hari' => 10, 'mulai' => '10:00', 'selesai' => '15:00',
                'tempat' => 'Ruang Kreatif Dago', 'alamat' => 'Jl. Ir. H. Juanda No. 45, Bandung', 'kota' => 'Bandung', 'status' => 'published',
                'deskripsi' => "Belajar merancang antarmuka dari nol: riset pengguna, wireframe, prototipe, dan uji kegunaan sederhana. Peserta membawa laptop sendiri.",
                'tiket' => [['Regular', 150000, 40, 3, -7, null], ['Paket Tim (2 orang)', 250000, 5, 2, -7, null]],
                'petugas' => ['officer2@tiketin.test'],
            ],
            [
                'slug' => 'festival-kuliner-nusantara', 'nama' => 'Festival Kuliner Nusantara', 'kategori' => 3,
                'organizer' => 'organizer2@tiketin.test', 'hari' => 21, 'mulai' => '10:00', 'selesai' => '21:00',
                'tempat' => 'Alun-Alun Selatan', 'alamat' => 'Jl. Alun-Alun Selatan, Yogyakarta', 'kota' => 'Yogyakarta', 'status' => 'published',
                'deskripsi' => "Lebih dari 60 tenda kuliner dari seluruh Indonesia, demo masak, dan panggung musik tradisional. Tiket masuk sudah termasuk kupon makan senilai Rp25.000.",
                'tiket' => [['Tiket Masuk', 35000, 800, 8, -5, null], ['Tiket Keluarga (4 orang)', 120000, 100, 3, -5, null]],
                'petugas' => ['officer1@tiketin.test'],
            ],
            [
                'slug' => 'pameran-seni-rupa-kontemporer', 'nama' => 'Pameran Seni Rupa Kontemporer', 'kategori' => 3,
                'organizer' => 'organizer1@tiketin.test', 'hari' => 28, 'mulai' => '11:00', 'selesai' => '20:00',
                'tempat' => 'Galeri Cahaya', 'alamat' => 'Jl. Kemang Selatan No. 8, Jakarta Selatan', 'kota' => 'Jakarta', 'status' => 'published',
                'deskripsi' => "Karya dari 40 perupa muda dengan tema ingatan kota. Tersedia tur kurator pada pukul 14.00 dan 18.00.",
                'tiket' => [['Umum', 50000, 300, 6, 3, null], ['Pelajar dan Mahasiswa', 30000, 200, 4, 3, null]],
                'petugas' => ['officer1@tiketin.test'],
            ],
            [
                'slug' => 'fun-run-komunitas-kota-apel', 'nama' => 'Fun Run Komunitas Kota Apel', 'kategori' => 4,
                'organizer' => 'organizer2@tiketin.test', 'hari' => 35, 'mulai' => '05:30', 'selesai' => '10:00',
                'tempat' => 'Alun-Alun Tugu', 'alamat' => 'Jl. Tugu No. 1, Malang', 'kota' => 'Malang', 'status' => 'published',
                'deskripsi' => "Lari santai 5 kilometer untuk semua usia. Peserta mendapat kaus, medali, dan sarapan. Pendaftaran ditutup H-3.",
                'tiket' => [['Pelari 5K', 95000, 250, 5, -3, -3 + 30], ['Anak-anak (di bawah 12 tahun)', 60000, 60, 4, -3, -3 + 30]],
                'petugas' => ['officer2@tiketin.test'],
            ],
            [
                'slug' => 'pentas-teater-anak-negeri', 'nama' => 'Pentas Teater Anak Negeri', 'kategori' => 1,
                'organizer' => 'organizer1@tiketin.test', 'hari' => 18, 'mulai' => '19:00', 'selesai' => '21:30',
                'tempat' => 'Gedung Kesenian Lawang', 'alamat' => 'Jl. Pandanaran No. 22, Semarang', 'kota' => 'Semarang', 'status' => 'published',
                'deskripsi' => "Pementasan teater berdurasi dua jam yang diangkat dari cerita rakyat pesisir utara Jawa. Cocok untuk keluarga.",
                'tiket' => [['Tribun', 85000, 120, 6, -6, null], ['Balkon', 120000, 3, 3, -6, null]],
                'petugas' => ['officer2@tiketin.test'],
            ],
            [
                'slug' => 'bootcamp-karier-mahasiswa', 'nama' => 'Bootcamp Karier Mahasiswa', 'kategori' => 2,
                'organizer' => 'organizer2@tiketin.test', 'hari' => 45, 'mulai' => '08:30', 'selesai' => '17:00',
                'tempat' => 'Auditorium Kampus Tengah', 'alamat' => 'Jl. Dr. Mansur No. 9, Medan', 'kota' => 'Medan', 'status' => 'published',
                'deskripsi' => "Dua sesi intensif tentang menyusun CV, wawancara kerja, dan portofolio. Ada sesi konsultasi singkat dengan praktisi.",
                'tiket' => [['Peserta', 65000, 120, 5, -2, null]],
                'petugas' => ['officer1@tiketin.test'],
            ],
            [
                'slug' => 'workshop-dasar-data-science', 'nama' => 'Workshop Dasar Data Science', 'kategori' => 2,
                'organizer' => 'organizer2@tiketin.test', 'hari' => -5, 'mulai' => '09:00', 'selesai' => '15:00',
                'tempat' => 'Laboratorium Komputer Gedung B', 'alamat' => 'Jl. Teknik Kimia No. 3, Surabaya', 'kota' => 'Surabaya', 'status' => 'published',
                'deskripsi' => "Workshop satu hari pengenalan analisis data dengan Python: membersihkan data, visualisasi, dan model sederhana. Acara ini sudah selesai.",
                'tiket' => [['Peserta', 100000, 40, 5, -35, -6]],
                'petugas' => ['officer1@tiketin.test'],
            ],
            [
                'slug' => 'malam-musik-akustik-pelabuhan', 'nama' => 'Malam Musik Akustik Pelabuhan', 'kategori' => 1,
                'organizer' => 'organizer1@tiketin.test', 'hari' => 60, 'mulai' => '19:30', 'selesai' => '22:30',
                'tempat' => 'Dermaga Losari', 'alamat' => 'Jl. Penghibur, Makassar', 'kota' => 'Makassar', 'status' => 'draft',
                'deskripsi' => "Acara masih dalam persiapan dan belum dipublikasikan.",
                'tiket' => [['Reguler', 100000, 200, 5, 10, null]],
                'petugas' => [],
            ],
        ];
    }

    // rencana poster untuk tools/make_posters.py: [berkas, judul, kategori, kota, tanggal, nomor gaya]
    public static function posterPlan(): array
    {
        $kategori = array_column(self::eventCategories(), 0);
        $rencana  = [];
        foreach (self::events() as $i => $e) {
            $rencana[] = [
                'seed-' . $e['slug'] . '.jpg', $e['nama'], $kategori[$e['kategori']], $e['kota'],
                tgl_id(date('Y-m-d', strtotime('+' . $e['hari'] . ' days')), false), $i,
            ];
        }

        return $rencana;
    }
}
