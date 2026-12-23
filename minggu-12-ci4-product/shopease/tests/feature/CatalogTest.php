<?php

namespace Tests\Feature;

use Tests\Support\ShopTestCase;

/**
 * @internal
 */
final class CatalogTest extends ShopTestCase
{
    public function testBerandaTidakMenampilkanProdukTidakTersedia(): void
    {
        $hasil = $this->get('/');
        $hasil->assertStatus(200);
        $hasil->assertDontSee('Jaket Bomber Hijau');
        $hasil->assertDontSee('Topi Baseball Polos');
    }

    public function testKatalogTidakMenampilkanProdukTidakTersedia(): void
    {
        foreach ([['katalog', []], ['katalog', ['page' => 2]], ['katalog', ['page' => 3]], ['kategori/fashion', []], ['kategori/aksesoris', []]] as [$uri, $query]) {
            $hasil = $this->get($uri, $query);
            $hasil->assertDontSee('Jaket Bomber Hijau');
            $hasil->assertDontSee('Topi Baseball Polos');
        }
    }

    public function testPaginationDelapanProdukPerHalaman(): void
    {
        $hal1 = $this->get('katalog');
        $this->assertSame(8, substr_count($hal1->getBody(), 'class="product-card'));
        $this->assertStringContainsString('19 produk ditemukan', $hal1->getBody());
        $hal3 = $this->get('katalog', ['page' => 3]);
        $this->assertSame(3, substr_count($hal3->getBody(), 'class="product-card'));
    }

    public function testUrutHargaTermurahDahulu(): void
    {
        $hasil = $this->get('katalog', ['sort' => 'harga_asc']);
        $this->assertLessThan(
            strpos($hasil->getBody(), 'Mug Keramik Matte'),
            strpos($hasil->getBody(), 'Gelang Tali Anyaman'),
        );
    }

    public function testPencarianTanpaHasil(): void
    {
        $hasil = $this->get('katalog', ['q' => 'zzzzzz']);
        $hasil->assertStatus(200);
        $hasil->assertSee('Produk tidak ditemukan');
    }

    public function testKeluaranDiEscape(): void
    {
        $hasil = $this->get('katalog', ['q' => '<script>alert(1)</script>']);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $hasil->getBody());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $hasil->getBody());
    }

    public function testPencarianDanFilterKategori(): void
    {
        $cari = $this->get('katalog', ['q' => 'earbuds']);
        $this->assertSame(1, substr_count($cari->getBody(), 'class="product-card'));
        $filter = $this->get('katalog', ['kategori' => 'olahraga']);
        $this->assertSame(4, substr_count($filter->getBody(), 'class="product-card'));
    }

    public function testNavbarMemuatKategoriDariViewCell(): void
    {
        $hasil = $this->get('about');
        $hasil->assertSee('Rumah &amp; Dapur');
    }
}
