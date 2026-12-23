<?php

namespace Tests\Feature;

use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use Tests\Support\ShopTestCase;

/**
 * Sepuluh skenario pengujian Hands-On Lab Minggu 12 (nomor dan nama sama dengan modul).
 *
 * @internal
 */
final class ProductHolTest extends ShopTestCase
{
    public function testHol01TambahKategori(): void
    {
        $hasil = $this->asAdmin()->postCsrf('admin/categories/store', ['name' => 'Buku & Alat Tulis', 'description' => 'Perlengkapan belajar']);
        $hasil->assertRedirectTo(site_url('admin/categories'));
        $this->assertSame('Kategori berhasil ditambahkan.', $_SESSION['success']);
        $baris = (new CategoryModel())->where('name', 'Buku & Alat Tulis')->first();
        $this->assertNotNull($baris, 'Kategori harus tersimpan.');
        $this->assertSame('buku-alat-tulis', $baris['slug']);
    }

    public function testHol02TambahProduk(): void
    {
        $hasil = $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct());
        $hasil->assertRedirectTo(site_url('admin/products'));
        $this->assertSame('Produk berhasil ditambahkan.', $_SESSION['success']);
        $baris = $this->productRow('Kemeja Flanel Uji');
        $this->assertNotNull($baris, 'Produk harus tersimpan.');
        $this->assertSame('kemeja-flanel-uji', $baris['slug']);
        $this->assertSame(12, (int) $baris['stock']);
    }

    public function testHol03ProdukTanpaKategoriDitolak(): void
    {
        $hasil = $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['id_category' => '']));
        $hasil->assertRedirect();
        $this->assertSame('Kategori wajib dipilih.', $_SESSION['errors']['id_category'] ?? null);
        $this->assertNull($this->productRow('Kemeja Flanel Uji'), 'Produk tidak boleh tersimpan.');
    }

    public function testHol04EditProduk(): void
    {
        $hasil = $this->asAdmin()->postCsrf('admin/products/update/1', $this->validProduct(['name' => 'Sepatu Sneakers Edisi Baru', 'price' => '325000', 'stock' => '15']));
        $hasil->assertRedirectTo(site_url('admin/products'));
        $this->assertSame('Produk berhasil diperbarui.', $_SESSION['success']);
        $baris = (new ProductModel())->find(1);
        $this->assertSame('Sepatu Sneakers Edisi Baru', $baris['name']);
        $this->assertSame('325000.00', $baris['price']);
    }

    public function testHol05HapusProduk(): void
    {
        $hasil = $this->asAdmin()->postCsrf('admin/products/delete/2');
        $hasil->assertRedirectTo(site_url('admin/products'));
        $this->assertSame('Produk berhasil dihapus.', $_SESSION['success']);
        $this->assertNull((new ProductModel())->find(2), 'Produk tidak boleh muncul lagi di daftar.');
    }

    public function testHol06UploadGambar(): void
    {
        $this->attach($this->makeImage('depan.png', 'png'), $this->makeImage('samping.jpg', 'jpeg'));
        $hasil = $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Produk Dengan Gambar']));
        $hasil->assertRedirectTo(site_url('admin/products'));
        $produk = $this->productRow('Produk Dengan Gambar');
        $gambar = (new ProductImageModel())->ordered((int) $produk['id_product']);
        $this->assertCount(2, $gambar);
        foreach ($gambar as $g) {
            $this->assertFileExists(FCPATH . 'uploads/products/' . $g['image'], 'Berkas gambar harus ada di disk.');
            $this->assertFileExists(FCPATH . 'uploads/products/thumb_' . $g['image'], 'Thumbnail harus ada di disk.');
            $this->assertMatchesRegularExpression('/^\d+_[0-9a-f]{20}\.(jpg|png|webp)$/', $g['image'], 'Nama berkas harus acak.');
        }
        $this->assertSame(1, (int) $gambar[0]['is_primary'], 'Gambar pertama otomatis menjadi gambar utama.');
        $this->assertSame(0, (int) $gambar[1]['is_primary']);
    }

    public function testHol07TambahProdukDenganStokNol(): void
    {
        $hasil = $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Produk Stok Nol', 'stock' => '0']));
        $hasil->assertRedirectTo(site_url('admin/products'));
        $baris = $this->productRow('Produk Stok Nol');
        $this->assertNotNull($baris);
        $this->assertSame(0, (int) $baris['stock']);
    }

    public function testHol08HapusKategoriYangMasihDigunakanDitolak(): void
    {
        $hasil = $this->asAdmin()->postCsrf('admin/categories/delete/1');
        $hasil->assertRedirectTo(site_url('admin/categories'));
        $this->assertSame('Kategori masih memiliki produk.', $_SESSION['error']);
        $this->assertNotNull((new CategoryModel())->find(1), 'Kategori harus tetap ada.');
    }

    public function testHol09CustomerMembukaHalamanAdminDitolak(): void
    {
        $this->asCustomer()->get('admin/products')->assertRedirectTo(site_url('/'));
        $this->assertSame('Kamu tidak punya akses ke halaman itu.', $_SESSION['error']);
    }

    public function testHol10OperatorMembukaHalamanProdukDiizinkan(): void
    {
        $hasil = $this->asOperator()->get('admin/products', ['q' => 'Sepatu']);
        $hasil->assertStatus(200);
        $hasil->assertSee('Sepatu Sneakers');
        $hasil->assertSee('Tambah Produk');
    }
}
