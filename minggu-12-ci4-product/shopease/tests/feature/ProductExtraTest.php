<?php

namespace Tests\Feature;

use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Models\StockMovementModel;
use Tests\Support\ShopTestCase;

/**
 * Uji tambahan di luar sepuluh skenario HOL: otorisasi per aksi, validasi server-side,
 * keamanan unggahan, galeri, mutasi stok, soft delete, slug, pencarian, CSV, dan katalog publik.
 *
 * @internal
 */
final class ProductExtraTest extends ShopTestCase
{
    // ===== Otorisasi per aksi =====

    /** @return array<string,array{0:string,1:string}> */
    public static function aksiKhususAdmin(): array
    {
        return [
            'hapus produk'     => ['post', 'admin/products/delete/1'],
            'tong sampah'      => ['get', 'admin/products/trash'],
            'pulihkan produk'  => ['post', 'admin/products/restore/1'],
            'hapus permanen'   => ['post', 'admin/products/purge/1'],
            'form kategori'    => ['get', 'admin/categories/create'],
            'simpan kategori'  => ['post', 'admin/categories/store'],
            'edit kategori'    => ['get', 'admin/categories/edit/1'],
            'update kategori'  => ['post', 'admin/categories/update/1'],
            'hapus kategori'   => ['post', 'admin/categories/delete/3'],
        ];
    }

    /** @dataProvider aksiKhususAdmin */
    public function testOperatorTidakBolehAksiKhususAdmin(string $metode, string $uri): void
    {
        $t = $this->asOperator();
        $hasil = $metode === 'post' ? $t->postCsrf($uri, ['name' => 'Coba Operator']) : $t->get($uri);
        $hasil->assertRedirectTo(site_url('/'));
        $this->assertNotNull((new ProductModel())->find(1), 'Produk 1 tidak boleh berubah.');
        $this->assertNotNull((new CategoryModel())->find(3), 'Kategori 3 tidak boleh berubah.');
        $this->assertNull((new CategoryModel())->where('name', 'Coba Operator')->first());
    }

    /** @return array<string,array{0:string,1:string}> */
    public static function semuaRouteAdmin(): array
    {
        return [
            'produk' => ['get', 'admin/products'], 'tambah' => ['get', 'admin/products/create'], 'edit' => ['get', 'admin/products/edit/1'],
            'simpan' => ['post', 'admin/products/store'], 'update' => ['post', 'admin/products/update/1'], 'dashboard' => ['get', 'admin/products/dashboard'],
            'ekspor' => ['get', 'admin/products/export'], 'kategori' => ['get', 'admin/categories'], 'inventori' => ['get', 'admin/inventory'],
            'detail stok' => ['get', 'admin/inventory/1'], 'mutasi' => ['post', 'admin/inventory/1/mutate'],
            'gambar utama' => ['post', 'admin/products/1/images/1/primary'], 'hapus gambar' => ['post', 'admin/products/1/images/1/delete'],
            'geser gambar' => ['post', 'admin/products/1/images/1/move/down'], 'hapus produk' => ['post', 'admin/products/delete/1'],
            'tong sampah' => ['get', 'admin/products/trash'], 'simpan kategori' => ['post', 'admin/categories/store'],
        ];
    }

    /** @dataProvider semuaRouteAdmin */
    public function testTamuDialihkanKeLoginDiSemuaRouteAdmin(string $metode, string $uri): void
    {
        $hasil = $metode === 'post' ? $this->postCsrf($uri, ['name' => 'Tamu']) : $this->get($uri);
        $hasil->assertRedirect();
        $this->assertStringContainsString('login', $hasil->getRedirectUrl());
    }

    /** @dataProvider semuaRouteAdmin */
    public function testCustomerDitolakDiSemuaRouteAdmin(string $metode, string $uri): void
    {
        $t = $this->asCustomer();
        $hasil = $metode === 'post' ? $t->postCsrf($uri, ['name' => 'Customer']) : $t->get($uri);
        $hasil->assertRedirectTo(site_url('/'));
        $this->assertNull((new CategoryModel())->where('name', 'Customer')->first());
    }

    public function testOperatorBolehLihatTambahDanEditProduk(): void
    {
        $this->asOperator()->get('admin/products/create')->assertStatus(200);
        $this->asOperator()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Dibuat Operator']))->assertRedirectTo(site_url('admin/products'));
        $this->assertNotNull($this->productRow('Dibuat Operator'));
        $this->asOperator()->get('admin/categories')->assertStatus(200);
    }

    public function testOperatorTidakMelihatTombolHapus(): void
    {
        $this->assertStringNotContainsString('Hapus produk ini?', $this->asOperator()->get('admin/products')->getBody());
        $this->assertStringContainsString('Hapus produk ini?', $this->asAdmin()->get('admin/products')->getBody());
    }

    // ===== Validasi server-side =====

    public function testIdKategoriPalsuDitolak(): void
    {
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['id_category' => '9999']))->assertRedirect();
        $this->assertSame('Kategori yang dipilih tidak ditemukan.', $_SESSION['errors']['id_category'] ?? null);
        $this->assertNull($this->productRow('Kemeja Flanel Uji'));
    }

    public function testStatusDiLuarEnumDitolak(): void
    {
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['status' => 'dihapus']))->assertRedirect();
        $this->assertSame('Status produk tidak valid.', $_SESSION['errors']['status'] ?? null);
        $this->assertNull($this->productRow('Kemeja Flanel Uji'));
    }

    public function testHargaNegatifStokNegatifDanNamaPendekDitolak(): void
    {
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'ab', 'price' => '-5', 'stock' => '-1']));
        $this->assertSame('Nama produk minimal 3 karakter.', $_SESSION['errors']['name'] ?? null);
        $this->assertSame('Harga tidak boleh negatif.', $_SESSION['errors']['price'] ?? null);
        $this->assertSame('Stok harus bilangan bulat 0 atau lebih.', $_SESSION['errors']['stock'] ?? null);
    }

    public function testEditDanUpdateProdukTidakAdaMenghasilkan404(): void
    {
        $this->actingAs404('admin/products/edit/9999', 'get');
        $this->actingAs404('admin/products/update/9999', 'post');
        $this->actingAs404('admin/categories/edit/9999', 'get');
        $this->actingAs404('admin/categories/update/9999', 'post');
    }

    private function actingAs404(string $uri, string $metode): void
    {
        $t = $this->asAdmin();
        try {
            $status = ($metode === 'post' ? $t->postCsrf($uri, $this->validProduct()) : $t->get($uri))->response()->getStatusCode();
        } catch (\CodeIgniter\Exceptions\PageNotFoundException) {
            $status = 404;
        }
        $this->assertSame(404, $status, $uri);
    }

    public function testHapusProdukTidakAdaMemberiPesan(): void
    {
        $this->asAdmin()->postCsrf('admin/products/delete/9999')->assertRedirectTo(site_url('admin/products'));
        $this->assertSame('Produk tidak ditemukan.', $_SESSION['error']);
    }

    public function testKategoriNamaPendekDitolak(): void
    {
        $this->asAdmin()->postCsrf('admin/categories/store', ['name' => 'ab']);
        $this->assertSame('Nama kategori minimal 3 karakter.', $_SESSION['errors']['name'] ?? null);
    }

    public function testKategoriKosongBisaDihapus(): void
    {
        $this->asAdmin()->postCsrf('admin/categories/store', ['name' => 'Kategori Kosong']);
        $id = (int) (new CategoryModel())->where('name', 'Kategori Kosong')->first()['id_category'];
        $this->asAdmin()->postCsrf('admin/categories/delete/' . $id)->assertRedirectTo(site_url('admin/categories'));
        $this->assertSame('Kategori berhasil dihapus.', $_SESSION['success']);
        $this->assertNull((new CategoryModel())->find($id));
    }

    public function testKategoriDenganProdukDiTongSampahTetapDitolak(): void
    {
        $this->asAdmin()->postCsrf('admin/products/delete/1');
        $this->asAdmin()->postCsrf('admin/products/delete/' . (int) (new ProductModel())->where('id_category', 1)->first()['id_product']);
        $this->asAdmin()->postCsrf('admin/categories/delete/1');
        $this->assertSame('Kategori masih memiliki produk.', $_SESSION['error']);
    }

    // ===== Keamanan unggahan =====

    public function testBerkasTeksBerekstensiPngDitolak(): void
    {
        $this->attach($this->makeRaw("<?php echo 'x'; ?>", 'shell.png'));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Palsu Png']))->assertRedirect();
        $this->assertStringContainsString('bukan gambar', $_SESSION['errors']['images'] ?? '');
        $this->assertNull($this->productRow('Palsu Png'));
        $this->assertSame([], $this->uploadedFiles());
    }

    public function testBerkasPhpBerekstensiPhpDitolak(): void
    {
        $this->attach($this->makeRaw('<?php phpinfo();', 'shell.php', 'image/png'));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Palsu Php']))->assertRedirect();
        $this->assertStringContainsString('ekstensi tidak diizinkan', $_SESSION['errors']['images'] ?? '');
        $this->assertNull($this->productRow('Palsu Php'));
    }

    public function testBerkasLebihDari2MbDitolakDanTidakAdaProdukTersisa(): void
    {
        $besar = "\x89PNG\r\n\x1a\n" . str_repeat('A', 2 * 1024 * 1024 + 10);
        $this->attach($this->makeImage('kecil.png'), $this->makeRaw($besar, 'besar.png'));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Produk Besar']))->assertRedirect();
        $this->assertStringContainsString('besar.png: ukuran melebihi batas 2 MB', $_SESSION['errors']['images'] ?? '');
        $this->assertNull($this->productRow('Produk Besar'), 'Tidak ada baris produk yang tersisa.');
        $this->assertSame([], $this->uploadedFiles(), 'Tidak ada berkas yang tersisa di disk.');
    }

    public function testLebihDariLimaBerkasDitolak(): void
    {
        $this->attach(...array_map(fn ($i) => $this->makeImage("f{$i}.png", 'png', 50, 50), range(1, 6)));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Enam Gambar']))->assertRedirect();
        $this->assertStringContainsString('Maksimal 5 gambar', $_SESSION['errors']['images'] ?? '');
        $this->assertNull($this->productRow('Enam Gambar'));
    }

    public function testGambarRusakMembatalkanSemuaTransaksi(): void
    {
        // PNG valid di bagian header (lolos MIME dan getimagesize) tetapi data terpotong, sehingga GD gagal membacanya.
        $utuh    = file_get_contents($this->makeImage('x.png', 'png', 600, 600, true)['tmp_name']);
        $rusak   = substr($utuh, 0, (int) (strlen($utuh) * 0.5));
        $this->attach($this->makeImage('bagus.png'), $this->makeRaw($rusak, 'rusak.png'));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Produk Rollback']))->assertRedirect();
        $this->assertNull($this->productRow('Produk Rollback'), 'Baris produk harus di-rollback.');
        $this->assertSame(0, (new ProductImageModel())->like('image', '_', 'none')->where('id_product >', 22)->countAllResults(), 'Tidak ada baris gambar baru.');
        $this->assertSame([], $this->uploadedFiles(), 'Berkas yang sudah sempat ditulis harus dihapus.');
        $this->assertArrayHasKey('form', $_SESSION['errors'] ?? []);
    }

    public function testNamaBerkasAcakDanEksifDibuang(): void
    {
        $this->attach($this->makeImage('Foto Pribadi (1).JPG', 'jpeg', 2400, 1800, true));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Produk Besar Resolusi']));
        $id   = (int) $this->productRow('Produk Besar Resolusi')['id_product'];
        $nama = (new ProductImageModel())->ordered($id)[0]['image'];
        $this->assertStringNotContainsString('Foto', $nama);
        [$w, $h] = getimagesize(FCPATH . 'uploads/products/' . $nama);
        $this->assertLessThanOrEqual(1600, max($w, $h), 'Gambar dikecilkan maksimal 1600 px.');
        [$tw, $th] = getimagesize(FCPATH . 'uploads/products/thumb_' . $nama);
        $this->assertSame([400, 400], [$tw, $th]);
        $this->assertStringNotContainsString('Exif', file_get_contents(FCPATH . 'uploads/products/' . $nama), 'Metadata EXIF tidak boleh ada.');
    }

    public function testFolderUnggahanMemilikiHtaccessAntiEksekusi(): void
    {
        $this->assertFileExists(FCPATH . 'uploads/products/.htaccess');
        $this->assertStringContainsString('Require all denied', file_get_contents(FCPATH . 'uploads/products/.htaccess'));
    }

    // ===== Galeri =====

    private function produkDenganTigaGambar(): int
    {
        $this->attach($this->makeImage('a.png'), $this->makeImage('b.jpg', 'jpeg'), $this->makeImage('c.webp', 'webp'));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Galeri Tiga']));

        return (int) $this->productRow('Galeri Tiga')['id_product'];
    }

    public function testGambarUtamaPindahSaatGambarUtamaDihapus(): void
    {
        $id     = $this->produkDenganTigaGambar();
        $model  = new ProductImageModel();
        $daftar = $model->ordered($id);
        $this->assertSame(1, (int) $daftar[0]['is_primary']);
        $berkas = $daftar[0]['image'];

        $this->asAdmin()->postCsrf("admin/products/{$id}/images/{$daftar[0]['id_image']}/delete")->assertRedirect();
        $this->assertFileDoesNotExist(FCPATH . 'uploads/products/' . $berkas, 'Berkas fisik ikut terhapus.');
        $this->assertFileDoesNotExist(FCPATH . 'uploads/products/thumb_' . $berkas);
        $sisa = $model->ordered($id);
        $this->assertCount(2, $sisa);
        $this->assertSame(1, (int) $sisa[0]['is_primary'], 'Gambar berikutnya menjadi utama.');
        $this->assertSame(1, $model->where('id_product', $id)->where('is_primary', 1)->countAllResults(), 'Selalu tepat satu gambar utama.');
    }

    public function testJadikanUtamaHanyaSatuGambarUtama(): void
    {
        $id     = $this->produkDenganTigaGambar();
        $model  = new ProductImageModel();
        $daftar = $model->ordered($id);
        $this->asAdmin()->postCsrf("admin/products/{$id}/images/{$daftar[2]['id_image']}/primary")->assertRedirect();
        $this->assertSame(1, $model->where('id_product', $id)->where('is_primary', 1)->countAllResults());
        $this->assertSame((int) $daftar[2]['id_image'], (int) $model->where('id_product', $id)->where('is_primary', 1)->first()['id_image']);
    }

    public function testUrutanGambarNaikTurun(): void
    {
        $id     = $this->produkDenganTigaGambar();
        $model  = new ProductImageModel();
        $awal   = array_column($model->ordered($id), 'id_image');
        $this->asAdmin()->postCsrf("admin/products/{$id}/images/{$awal[2]}/move/up")->assertRedirect();
        $this->assertSame([$awal[0], $awal[2], $awal[1]], array_column($model->ordered($id), 'id_image'));
        $this->asAdmin()->postCsrf("admin/products/{$id}/images/{$awal[2]}/move/down")->assertRedirect();
        $this->assertSame($awal, array_column($model->ordered($id), 'id_image'));
        // Geser gambar teratas ke atas ditolak dengan pesan.
        $this->asAdmin()->postCsrf("admin/products/{$id}/images/{$awal[0]}/move/up");
        $this->assertSame($awal, array_column($model->ordered($id), 'id_image'));
    }

    public function testGambarProdukLainTidakBisaDikelolaLewatIdProdukLain(): void
    {
        $id   = $this->produkDenganTigaGambar();
        $img  = (new ProductImageModel())->ordered($id)[0];
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->asAdmin()->postCsrf("admin/products/1/images/{$img['id_image']}/delete");
    }

    public function testTambahGambarKeProdukYangSudahAdaTidakMengubahGambarUtama(): void
    {
        $id    = $this->produkDenganTigaGambar();
        $model = new ProductImageModel();
        $utama = (int) $model->ordered($id)[0]['id_image'];
        $this->attach($this->makeImage('tambah.png'));
        $this->asAdmin()->postCsrf('admin/products/update/' . $id, $this->validProduct(['name' => 'Galeri Tiga']))->assertRedirectTo(site_url('admin/products'));
        $this->assertCount(4, $model->ordered($id));
        $this->assertSame($utama, (int) $model->where('id_product', $id)->where('is_primary', 1)->first()['id_image']);
    }

    // ===== Stok dan mutasi =====

    public function testStokAwalProdukBaruTercatatMasuk(): void
    {
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Stok Awal', 'stock' => '7']));
        $id = (int) $this->productRow('Stok Awal')['id_product'];
        $m  = (new StockMovementModel())->where('id_product', $id)->findAll();
        $this->assertCount(1, $m);
        $this->assertSame(['in', 7, 0, 7, 'Stok awal'], [$m[0]['type'], (int) $m[0]['qty'], (int) $m[0]['stock_before'], (int) $m[0]['stock_after'], $m[0]['reason']]);
    }

    public function testMutasiMasukDanKeluar(): void
    {
        $this->asOperator()->postCsrf('admin/inventory/1/mutate', ['type' => 'in', 'qty' => '5', 'reason' => 'Restock dari pemasok'])->assertRedirectTo(site_url('admin/inventory/1'));
        $this->assertSame(20, (int) (new ProductModel())->find(1)['stock']);
        $this->asOperator()->postCsrf('admin/inventory/1/mutate', ['type' => 'out', 'qty' => '8', 'reason' => 'Rusak di gudang']);
        $this->assertSame(12, (int) (new ProductModel())->find(1)['stock']);
        $riwayat = (new StockMovementModel())->history(1, null, null, null)->findAll();
        $this->assertSame(['out', 'in', 'in'], array_column($riwayat, 'type'));
        $this->assertSame((int) $this->userRow('operator@shopease.test')['id_user'], (int) $riwayat[0]['id_user']);
    }

    public function testMutasiKeluarMelebihiStokDitolak(): void
    {
        $this->asAdmin()->postCsrf('admin/inventory/1/mutate', ['type' => 'out', 'qty' => '16', 'reason' => 'Terlalu banyak']);
        $this->assertStringContainsString('Stok tidak mencukupi', $_SESSION['error']);
        $this->assertSame(15, (int) (new ProductModel())->find(1)['stock'], 'Stok tidak boleh negatif atau berubah.');
        $this->assertSame(1, (new StockMovementModel())->where('id_product', 1)->countAllResults(), 'Tidak ada mutasi baru.');
    }

    public function testMutasiTanpaAlasanDitolak(): void
    {
        $this->asAdmin()->postCsrf('admin/inventory/1/mutate', ['type' => 'in', 'qty' => '5', 'reason' => '']);
        $this->assertSame('Alasan wajib diisi.', $_SESSION['errors']['reason'] ?? null);
        $this->assertSame(15, (int) (new ProductModel())->find(1)['stock']);
    }

    public function testMutasiJumlahNolAtauNegatifDitolak(): void
    {
        foreach (['0', '-3', 'abc', '1.5'] as $qty) {
            $this->asAdmin()->postCsrf('admin/inventory/1/mutate', ['type' => 'in', 'qty' => $qty, 'reason' => 'Uji jumlah']);
            $this->assertArrayHasKey('qty', $_SESSION['errors'] ?? [], "qty={$qty}");
        }
        $this->assertSame(15, (int) (new ProductModel())->find(1)['stock']);
    }

    public function testPenyesuaianMenetapkanStokBaru(): void
    {
        $this->asAdmin()->postCsrf('admin/inventory/1/mutate', ['type' => 'adjustment', 'qty' => '9', 'reason' => 'Hasil stok opname']);
        $this->assertSame(9, (int) (new ProductModel())->find(1)['stock']);
        $m = (new StockMovementModel())->history(1, 'adjustment', null, null)->first();
        $this->assertSame([15, 9], [(int) $m['stock_before'], (int) $m['stock_after']]);
    }

    public function testPerubahanStokLewatEditProdukTercatatAdjustment(): void
    {
        $this->asAdmin()->postCsrf('admin/products/update/1', $this->validProduct(['name' => 'Sepatu Sneakers', 'stock' => '4']))->assertRedirectTo(site_url('admin/products'));
        $this->assertSame(4, (int) (new ProductModel())->find(1)['stock']);
        $m = (new StockMovementModel())->history(1, 'adjustment', null, null)->first();
        $this->assertNotNull($m);
        $this->assertSame('Edit produk', $m['reason']);
        $this->assertSame([15, 4], [(int) $m['stock_before'], (int) $m['stock_after']]);
    }

    public function testEditTanpaPerubahanStokTidakMencatatMutasi(): void
    {
        $this->asAdmin()->postCsrf('admin/products/update/1', $this->validProduct(['name' => 'Sepatu Sneakers', 'stock' => '15', 'price' => '300000']));
        $this->assertSame(1, (new StockMovementModel())->where('id_product', 1)->countAllResults());
    }

    public function testRiwayatBisaDifilterJenisDanTanggal(): void
    {
        $this->asAdmin()->postCsrf('admin/inventory/1/mutate', ['type' => 'out', 'qty' => '1', 'reason' => 'Sampel foto']);
        $hanyaKeluar = $this->asAdmin()->get('admin/inventory/1', ['type' => 'out'])->getBody();
        $this->assertStringContainsString('Sampel foto', $hanyaKeluar);
        $this->assertStringNotContainsString('Stok awal', $hanyaKeluar);
        $kemarin = $this->asAdmin()->get('admin/inventory/1', ['to' => date('Y-m-d', strtotime('-2 days'))])->getBody();
        $this->assertStringContainsString('Belum ada riwayat mutasi.', $kemarin);
    }

    // ===== Soft delete =====

    public function testSoftDeleteRestoreDanHapusPermanenMenghapusBerkas(): void
    {
        $id     = $this->produkDenganTigaGambar();
        $berkas = array_column((new ProductImageModel())->ordered($id), 'image');

        $this->asAdmin()->postCsrf('admin/products/delete/' . $id)->assertRedirectTo(site_url('admin/products'));
        $this->assertNull((new ProductModel())->find($id), 'Hilang dari daftar.');
        $this->assertNotNull((new ProductModel())->onlyDeleted()->find($id), 'Ada di tong sampah.');
        $this->assertStringContainsString('Galeri Tiga', $this->asAdmin()->get('admin/products/trash')->getBody());
        $this->assertNotContainsString('Galeri Tiga', $this->namaDiDaftar());
        foreach ($berkas as $b) {
            $this->assertFileExists(FCPATH . 'uploads/products/' . $b, 'Berkas masih ada selama di tong sampah.');
        }

        $this->asAdmin()->postCsrf('admin/products/restore/' . $id);
        $this->assertNotNull((new ProductModel())->find($id), 'Pulih.');

        $this->asAdmin()->postCsrf('admin/products/delete/' . $id);
        $this->asAdmin()->postCsrf('admin/products/purge/' . $id)->assertRedirectTo(site_url('admin/products/trash'));
        $this->assertNull((new ProductModel())->withDeleted()->find($id), 'Baris hilang permanen.');
        $this->assertSame(0, (new ProductImageModel())->where('id_product', $id)->countAllResults());
        foreach ($berkas as $b) {
            $this->assertFileDoesNotExist(FCPATH . 'uploads/products/' . $b);
            $this->assertFileDoesNotExist(FCPATH . 'uploads/products/thumb_' . $b);
        }
    }

    private function namaDiDaftar(): string
    {
        return implode('|', array_column((new ProductModel())->adminListing()->findAll(), 'name'));
    }

    private function assertNotContainsString(string $needle, string $haystack): void
    {
        $this->assertStringNotContainsString($needle, $haystack);
    }

    public function testPurgeProdukYangTidakDiTongSampahDitolak(): void
    {
        $this->asAdmin()->postCsrf('admin/products/purge/1');
        $this->assertSame('Produk tidak ditemukan di tong sampah.', $_SESSION['error']);
        $this->assertNotNull((new ProductModel())->find(1));
    }

    // ===== Slug =====

    public function testSlugUnikDenganSufiksAngkaBukanWaktu(): void
    {
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Sepatu Sneakers']));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Sepatu Sneakers']));
        $slug = array_column((new ProductModel())->where('name', 'Sepatu Sneakers')->findAll(), 'slug');
        sort($slug);
        $this->assertSame(['sepatu-sneakers', 'sepatu-sneakers-2', 'sepatu-sneakers-3'], $slug);
    }

    public function testSlugTetapUnikTerhadapProdukDiTongSampah(): void
    {
        $this->asAdmin()->postCsrf('admin/products/delete/1');
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => 'Sepatu Sneakers']));
        $baru = (new ProductModel())->where('name', 'Sepatu Sneakers')->first();
        $this->assertSame('sepatu-sneakers-2', $baru['slug']);
        // Memulihkan produk lama tidak boleh menabrak UNIQUE.
        $this->asAdmin()->postCsrf('admin/products/restore/1');
        $this->assertSame(2, (new ProductModel())->where('name', 'Sepatu Sneakers')->countAllResults());
    }

    public function testSlugDariNamaBerkarakterAneh(): void
    {
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => '  Kaos "Polos" <b>Hitam</b> / 100% Katun!!  ']));
        $baris = (new ProductModel())->orderBy('id_product', 'DESC')->first();
        $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $baris['slug']);
    }

    public function testNamaProdukDiRenderDenganEscape(): void
    {
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => '<script>alert(1)</script> Xss']));
        $badan = $this->asAdmin()->get('admin/products')->getBody();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $badan);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $badan);
    }

    // ===== Pencarian, filter, pagination =====

    public function testPencarianNamaDanFilterKategori(): void
    {
        $h = $this->asAdmin()->get('admin/products', ['q' => 'headphone'])->getBody();
        $this->assertStringContainsString('Headphone Bluetooth', $h);
        $this->assertStringNotContainsString('Sepatu Sneakers', $h);
        $kat = $this->asAdmin()->get('admin/products', ['category' => 3])->getBody();
        $this->assertStringContainsString('Dumbbell Neoprene 5 kg', $kat);
        $this->assertStringNotContainsString('Headphone Bluetooth', $kat);
    }

    public function testPencarianPersenGarisBawahDanSqlInjectionAman(): void
    {
        foreach (['%', '_', "' OR '1'='1", "'; DROP TABLE products; --", '" OR 1=1 --', '\\'] as $q) {
            $hasil = $this->asAdmin()->get('admin/products', ['q' => $q]);
            $hasil->assertStatus(200);
            $hasil->assertSee('Belum ada data produk.');
        }
        $this->assertSame(22, (new ProductModel())->countAllResults(), 'Tabel produk utuh.');
    }

    public function testPencarianKatalogPublikJugaMengescapeWildcard(): void
    {
        foreach (['%', '_', "' OR 1=1 --"] as $q) {
            $this->get('katalog', ['q' => $q])->assertSee('0 produk ditemukan');
        }
    }

    public function testFilterStatusDanStok(): void
    {
        $this->assertStringNotContainsString('Sepatu Sneakers', $this->asAdmin()->get('admin/products', ['status' => 'tidak_tersedia'])->getBody());
        $habis = $this->asAdmin()->get('admin/products', ['stok' => 'habis'])->getBody();
        $this->assertStringContainsString('Blender Portabel', $habis);
        $this->assertStringNotContainsString('Dumbbell Neoprene', $habis);
        $rendah = $this->asAdmin()->get('admin/products', ['stok' => 'rendah'])->getBody();
        $this->assertStringContainsString('Dumbbell Neoprene', $rendah);
        $this->assertStringNotContainsString('Blender Portabel', $rendah);
    }

    public function testPaginationSepuluhPerHalaman(): void
    {
        $h1 = $this->asAdmin()->get('admin/products')->getBody();
        $this->assertSame(10, substr_count($h1, 'id="produk-'));
        $this->assertStringContainsString('22 produk', $h1);
        $this->assertSame(2, substr_count($this->asAdmin()->get('admin/products', ['page' => 3])->getBody(), 'id="produk-'));
    }

    // ===== CSV =====

    public function testEksporCsvMengikutiFilterDanMenetralkanRumus(): void
    {
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => '=HYPERLINK("http://x.test","klik")']));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => '+cmd|calc']));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => '@SUM(1+1)']));
        $this->asAdmin()->postCsrf('admin/products/store', $this->validProduct(['name' => '-2+3 Kaos']));
        $hasil = $this->asAdmin()->get('admin/products/export');
        $hasil->assertStatus(200);
        $this->assertStringContainsString('text/csv', $hasil->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment; filename="produk-', $hasil->response()->getHeaderLine('Content-Disposition'));
        $csv = $hasil->getBody();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+cmd|calc", $csv);
        $this->assertStringContainsString("'@SUM(1+1)", $csv);
        $this->assertStringContainsString("'-2+3 Kaos", $csv);
        $this->assertDoesNotMatchRegularExpression('/(^|,)"?[=+\-@]/m', preg_replace('/^\xEF\xBB\xBF/', '', explode("\n", $csv, 2)[1]), 'Tidak ada sel yang diawali = + - @.');

        $terfilter = $this->asAdmin()->get('admin/products/export', ['category' => 3])->getBody();
        $this->assertStringContainsString('Dumbbell Neoprene 5 kg', $terfilter);
        $this->assertStringNotContainsString('Headphone Bluetooth', $terfilter);
    }

    // ===== Dashboard produk =====

    public function testDashboardProdukMenampilkanAngkaYangBenar(): void
    {
        $badan = $this->asOperator()->get('admin/products/dashboard')->getBody();
        $this->assertMatchesRegularExpression('/id="stat-total"><span class="stat-num">22</', $badan);
        $this->assertMatchesRegularExpression('/id="stat-kategori"><span class="stat-num">5</', $badan);
        $this->assertMatchesRegularExpression('/id="stat-tersedia"><span class="stat-num">19</', $badan);
        $this->assertMatchesRegularExpression('/id="stat-tidak"><span class="stat-num">3</', $badan);
        $this->assertMatchesRegularExpression('/id="stat-habis"><span class="stat-num text-danger">3</', $badan);
    }

    // ===== Katalog publik =====

    public function testProdukTidakTersediaDanTerhapusMenghasilkan404DiKatalog(): void
    {
        $this->assertNotFound('produk/jaket-bomber-hijau');           // status tidak_tersedia
        $this->get('produk/sepatu-sneakers')->assertStatus(200);
        $this->asAdmin()->postCsrf('admin/products/delete/1');
        $this->assertNotFound('produk/sepatu-sneakers');              // soft delete
        $this->assertStringNotContainsString('Sepatu Sneakers', $this->get('katalog')->getBody());
    }

    public function testKatalogMenampilkanGaleriLabelStokTerbatasDanHabis(): void
    {
        $detail = $this->get('produk/sepatu-sneakers')->getBody();
        $this->assertStringContainsString('id="galeri-produk"', $detail, 'Galeri tampil bila gambar lebih dari satu.');
        $this->assertStringContainsString('seed-sepatu-sneakers-1.jpg', $detail);

        $terbatas = $this->get('produk/smartwatch-fit-pro')->getBody();
        $this->assertStringContainsString('Stok terbatas', $terbatas);

        $habis = $this->get('produk/blender-portabel')->getBody();
        $this->assertStringContainsString('Stok Habis', $habis);
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*id="btn-keranjang"/', $habis, 'Tombol keranjang nonaktif.');
    }

    public function testKartuKatalogMemakaiThumbnail(): void
    {
        $this->assertStringContainsString('thumb_seed-', $this->get('katalog')->getBody());
    }
}
