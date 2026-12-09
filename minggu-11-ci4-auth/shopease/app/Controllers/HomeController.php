<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

/** Beranda dan halaman Tentang. Controller hanya mengambil data dari model lalu memanggil view. */
class HomeController extends BaseController
{
    public function index(): string
    {
        $produk = model(ProductModel::class);

        return view('home/index', [
            'banners'     => $this->banners(),
            'categories'  => model(CategoryModel::class)->withProductCount(),
            'featured'    => $produk->featured(4),
            'latest'      => $produk->latest(4),
            'bestSellers' => $produk->bestSellers(4),
        ]);
    }

    public function about(): string
    {
        $produk = model(ProductModel::class);

        return view('pages/about', [
            'totalProduk'   => $produk->countActive(),
            'totalKategori' => model(CategoryModel::class)->countAllResults(),
            'totalTerjual'  => (int) ($produk->selectSum('sold_count', 'total')->first()['total'] ?? 0),
        ]);
    }

    /** Konten slide banner. Gambarnya SVG buatan sendiri di public/uploads/products. */
    private function banners(): array
    {
        return [
            ['image' => 'banner-1.svg', 'label' => 'Koleksi baru', 'title' => 'Belanja kebutuhan harian dengan lebih tenang',
             'text' => 'Pilihan produk elektronik, fashion, dan perlengkapan rumah dari satu toko.', 'cta' => 'Lihat katalog', 'route' => 'catalog'],
            ['image' => 'banner-2.svg', 'label' => 'Penawaran bulan ini', 'title' => 'Produk terlaris dengan harga bersahabat',
             'text' => 'Temukan barang yang paling banyak dipilih pelanggan ShopEase.', 'cta' => 'Cari produk terlaris', 'route' => 'catalog'],
            ['image' => 'banner-3.svg', 'label' => 'Layanan', 'title' => 'Dikemas rapi dan dikirim dengan cepat',
             'text' => 'Setiap pesanan diperiksa sebelum dikirim agar sampai dalam kondisi baik.', 'cta' => 'Pelajari tentang kami', 'route' => 'about'],
        ];
    }
}
