<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data contoh milik saya (bukan bagian HOL): dua kategori tambahan, 20 produk dengan
 * variasi stok (0, 1 sampai 5, banyak) dan status tidak_tersedia, 1 sampai 3 gambar per
 * produk, dan stok awal tercatat sebagai mutasi `in`. Dijalankan setelah data awal HOL.
 * Berkas gambar dibuat oleh tools/make_images.py dan sudah ada di public/uploads/products.
 */
class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = time();
        $kat = ShopData::categories();

        // Ikon kategori HOL (kolom tambahan) dan dua kategori contoh.
        foreach (ShopData::holCategoryExtras() as $slug => [$ikon]) {
            $this->db->table('categories')->where('slug', $slug)->update(['icon' => $ikon]);
        }
        foreach (['rumah-dapur', 'aksesoris'] as $slug) {
            [$nama, $deskripsi, $ikon] = $kat[$slug];
            $this->db->table('categories')->insert([
                'name' => $nama, 'slug' => $slug, 'description' => $deskripsi, 'icon' => $ikon,
                'created_at' => date('Y-m-d H:i:s', $now), 'updated_at' => date('Y-m-d H:i:s', $now),
            ]);
        }
        $idKategori = [];
        foreach ($this->db->table('categories')->get()->getResultArray() as $k) {
            $idKategori[$k['slug']] = (int) $k['id_category'];
        }

        // Produk HOL mendapat data pendukung (terjual, gambar, stok awal).
        $this->db->table('products')->where('slug', 'sepatu-sneakers')->update(['sold_count' => 64]);
        $this->db->table('products')->where('slug', 'headphone-bluetooth')->update(['sold_count' => 41, 'is_featured' => 1]);
        $hol = [];
        foreach ($this->db->table('products')->get()->getResultArray() as $p) {
            $hol[$p['slug']] = $p;
        }
        $this->images((int) $hol['sepatu-sneakers']['id_product'], 'sepatu-sneakers', 2);
        $this->images((int) $hol['headphone-bluetooth']['id_product'], 'headphone-bluetooth', 2);
        $this->initialStock((int) $hol['sepatu-sneakers']['id_product'], (int) $hol['sepatu-sneakers']['stock']);
        $this->initialStock((int) $hol['headphone-bluetooth']['id_product'], (int) $hol['headphone-bluetooth']['stock']);

        // 20 produk contoh. Produk terakhir di daftar dibuat paling baru.
        $jumlah = count(ShopData::products());
        foreach (ShopData::products() as $i => [$k, $nama, $slug, , $harga, $stok, $terjual, $status, $unggulan, $deskripsi]) {
            $dibuat = date('Y-m-d H:i:s', $now - ($jumlah - $i) * 3600);
            $this->db->table('products')->insert([
                'id_category' => $idKategori[$k], 'name' => $nama, 'slug' => $slug, 'description' => $deskripsi,
                'price' => $harga, 'stock' => $stok, 'status' => $status, 'sold_count' => $terjual, 'is_featured' => $unggulan,
                'created_at' => $dibuat, 'updated_at' => $dibuat,
            ]);
            $id = (int) $this->db->insertID();
            $this->images($id, $slug, ShopData::imageCount($i));
            $this->initialStock($id, $stok, $dibuat);
        }
    }

    private function images(int $idProduct, string $slug, int $jumlah): void
    {
        foreach (ShopData::imageNames($slug, $jumlah) as $urut => $berkas) {
            $this->db->table('product_images')->insert([
                'id_product' => $idProduct, 'image' => $berkas, 'is_primary' => $urut === 0 ? 1 : 0,
                'sort_order' => $urut, 'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    private function initialStock(int $idProduct, int $stok, ?string $waktu = null): void
    {
        if ($stok < 1) {
            return;
        }
        $this->db->table('stock_movements')->insert([
            'id_product' => $idProduct, 'type' => 'in', 'qty' => $stok, 'stock_before' => 0, 'stock_after' => $stok,
            'reason' => 'Stok awal', 'id_user' => null, 'created_at' => $waktu ?? date('Y-m-d H:i:s'),
        ]);
    }
}
