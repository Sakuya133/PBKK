<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data awal produk persis Hands-On Lab Minggu 12 (Tahap 1):
 * Sepatu Sneakers (id_category 1) dan Headphone Bluetooth (id_category 2).
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach (ShopData::holProducts() as [$idKat, $nama, $slug, $deskripsi, $harga, $stok, $status]) {
            $rows[] = [
                'id_category' => $idKat, 'name' => $nama, 'slug' => $slug, 'description' => $deskripsi,
                'price' => $harga, 'stock' => $stok, 'status' => $status,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        $this->db->table('products')->insertBatch($rows);
    }
}
