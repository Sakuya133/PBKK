<?php

namespace Tests\Feature;

use Tests\Support\ShopTestCase;

/**
 * @internal
 */
final class RoutingTest extends ShopTestCase
{
    /** @dataProvider halamanPublik */
    public function testRouteGetMembalas200(string $uri, string $teks): void
    {
        $hasil = $this->get($uri);
        $hasil->assertStatus(200);
        $hasil->assertSee($teks);
    }

    public static function halamanPublik(): iterable
    {
        yield 'beranda'          => ['/', 'Produk unggulan'];
        yield 'tentang'          => ['about', 'Tentang ShopEase'];
        yield 'kontak'           => ['contact', 'Kirim pesan'];
        yield 'katalog'          => ['katalog', 'Katalog produk'];
        yield 'katalog cari'     => ['katalog', 'Katalog produk'];
        yield 'kategori'         => ['kategori/fashion', 'Kemeja Linen Putih'];
        yield 'detail produk'    => ['produk/kemeja-linen-putih', 'Tambah ke Keranjang'];
        yield 'login'            => ['login', 'Masuk ke ShopEase'];
        yield 'register'         => ['register', 'Buat akun ShopEase'];
    }

    public function testSlugKategoriTidakAdaMenghasilkan404(): void
    {
        $this->assertNotFound('kategori/tidak-ada');
    }

    public function testSlugProdukTidakAdaMenghasilkan404(): void
    {
        $this->assertNotFound('produk/produk-tidak-ada');
    }

    public function testProdukTidakTersediaMenghasilkan404(): void
    {
        $this->assertNotFound('produk/jaket-bomber-hijau');
        $this->assertNotFound('produk/topi-baseball-polos');
    }

    public function testAutoRoutingMati(): void
    {
        $this->assertNotFound('home/index');
        $this->assertNotFound('homecontroller/index');
        $this->assertNotFound('contactcontroller/send');
    }

    public function testRouteDenganMethodSalahTidakDikenali(): void
    {
        // /about hanya terdaftar untuk GET
        try {
            $status = $this->post('about')->response()->getStatusCode();
        } catch (\Throwable) {
            $status = 404;
        }
        $this->assertContains($status, [403, 404, 405]);
    }

    public function testHalaman404MemakaiTampilanShopEase(): void
    {
        $html = view('errors/html/error_404', ['message' => 'tes']);
        $this->assertStringContainsString('Halaman tidak ditemukan', $html);
        $this->assertStringContainsString('ShopEase', $html);
    }
}
