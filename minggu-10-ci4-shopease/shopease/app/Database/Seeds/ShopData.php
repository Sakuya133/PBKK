<?php

namespace App\Database\Seeds;

/**
 * Data fiktif toko. Dipakai bersama oleh seeder dan generator gambar (tools/make_images.php).
 */
class ShopData
{
    /** slug => [nama, deskripsi, ikon Bootstrap Icons, warna gambar] */
    public static function categories(): array
    {
        return [
            'elektronik'  => ['Elektronik', 'Gawai dan aksesoris elektronik untuk kerja dan hiburan.', 'bi-phone', '#3d7a8a'],
            'fashion'     => ['Fashion', 'Pakaian dan tas harian dengan potongan sederhana.', 'bi-handbag', '#c4634f'],
            'rumah-dapur' => ['Rumah & Dapur', 'Perlengkapan memasak dan penataan rumah.', 'bi-house-heart', '#2e6a4f'],
            'olahraga'    => ['Olahraga', 'Peralatan latihan untuk di rumah maupun di luar.', 'bi-trophy', '#b98a2e'],
            'aksesoris'   => ['Aksesoris', 'Pelengkap gaya yang praktis dipakai setiap hari.', 'bi-watch', '#7a5c8f'],
        ];
    }

    /** [kategori, nama, slug, ikon gambar, harga, stok, terjual, status, unggulan, deskripsi] */
    public static function products(): array
    {
        return [
            ['elektronik', 'Earbuds Nirkabel Aero', 'earbuds-nirkabel-aero', 'headphones', 349000, 40, 128, 'active', 1, 'Earbuds Bluetooth 5.3 dengan casing pengisi daya. Baterai hingga 24 jam bersama casing.'],
            ['elektronik', 'Smartwatch Fit Pro', 'smartwatch-fit-pro', 'watch', 799000, 25, 74, 'active', 1, 'Jam pintar dengan pemantau detak jantung, tidur, dan 20 mode olahraga.'],
            ['elektronik', 'Speaker Bluetooth Mini', 'speaker-bluetooth-mini', 'speaker', 259000, 60, 96, 'active', 0, 'Speaker portabel tahan cipratan air dengan suara jernih dan baterai 12 jam.'],
            ['elektronik', 'Power Bank 20.000 mAh', 'power-bank-20000-mah', 'battery', 289000, 55, 143, 'active', 0, 'Power bank kapasitas besar dengan dua port USB-C dan satu USB-A, pengisian cepat 22,5 W.'],
            ['fashion', 'Kemeja Linen Putih', 'kemeja-linen-putih', 'shirt', 189000, 70, 88, 'active', 1, 'Kemeja linen ringan yang sejuk dipakai harian, tersedia ukuran S sampai XL.'],
            ['fashion', 'Sneakers Kanvas Urban', 'sneakers-kanvas-urban', 'shoe', 329000, 45, 112, 'active', 1, 'Sepatu kanvas dengan sol karet empuk, cocok untuk aktivitas santai.'],
            ['fashion', 'Jaket Bomber Hijau', 'jaket-bomber-hijau', 'jacket', 459000, 0, 31, 'inactive', 0, 'Jaket bomber warna hijau tua. Produk dinonaktifkan sementara.'],
            ['fashion', 'Tas Selempang Kanvas', 'tas-selempang-kanvas', 'bag', 215000, 38, 67, 'active', 0, 'Tas selempang kanvas tebal dengan dua kompartemen dan saku tersembunyi.'],
            ['rumah-dapur', 'Panci Anti Lengket 24 cm', 'panci-anti-lengket-24-cm', 'pot', 235000, 50, 59, 'active', 1, 'Panci berlapis anti lengket, aman untuk kompor gas dan listrik.'],
            ['rumah-dapur', 'Blender Portabel', 'blender-portabel', 'bottle', 275000, 33, 82, 'active', 0, 'Blender botol isi ulang USB untuk jus dan smoothie, mudah dibawa.'],
            ['rumah-dapur', 'Lampu Meja LED', 'lampu-meja-led', 'lamp', 169000, 47, 54, 'active', 1, 'Lampu meja dengan tiga tingkat kecerahan dan lengan yang bisa diatur.'],
            ['rumah-dapur', 'Mug Keramik Matte', 'mug-keramik-matte', 'mug', 59000, 120, 210, 'active', 0, 'Mug keramik doff 350 ml, nyaman digenggam dan aman untuk pencuci piring.'],
            ['olahraga', 'Matras Yoga Premium', 'matras-yoga-premium', 'mat', 199000, 42, 77, 'active', 1, 'Matras yoga 6 mm anti selip dengan permukaan halus dan tali pengikat.'],
            ['olahraga', 'Dumbbell Neoprene 5 kg', 'dumbbell-neoprene-5-kg', 'dumbbell', 149000, 64, 91, 'active', 0, 'Sepasang dumbbell berlapis neoprene yang tidak licin, bobot 5 kg per sisi.'],
            ['olahraga', 'Botol Minum Sport 1 L', 'botol-minum-sport-1-l', 'bottle', 79000, 90, 156, 'active', 0, 'Botol minum 1 liter bebas BPA dengan penanda waktu minum.'],
            ['olahraga', 'Bola Futsal Pro', 'bola-futsal-pro', 'ball', 175000, 36, 48, 'active', 0, 'Bola futsal ukuran 4 dengan jahitan tahan lama dan pantulan rendah.'],
            ['aksesoris', 'Dompet Kulit Slim', 'dompet-kulit-slim', 'wallet', 145000, 52, 119, 'active', 1, 'Dompet tipis dengan enam slot kartu dan satu kantong uang.'],
            ['aksesoris', 'Kacamata Hitam Retro', 'kacamata-hitam-retro', 'glasses', 125000, 44, 63, 'active', 0, 'Kacamata hitam berlensa polarisasi dengan perlindungan UV400.'],
            ['aksesoris', 'Topi Baseball Polos', 'topi-baseball-polos', 'cap', 85000, 0, 22, 'inactive', 0, 'Topi baseball katun polos. Produk dinonaktifkan sementara.'],
            ['aksesoris', 'Gelang Tali Anyaman', 'gelang-tali-anyaman', 'watch', 49000, 150, 187, 'active', 0, 'Gelang tali anyaman dengan kait magnet, tersedia dalam beberapa warna.'],
        ];
    }
}
