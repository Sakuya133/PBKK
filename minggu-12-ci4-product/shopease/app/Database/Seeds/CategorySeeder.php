<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data awal kategori persis Hands-On Lab Minggu 12 (Tahap 1):
 * Fashion, Elektronik, Olahraga.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach (ShopData::holCategories() as [$nama, $slug, $deskripsi]) {
            $rows[] = ['name' => $nama, 'slug' => $slug, 'description' => $deskripsi, 'created_at' => $now, 'updated_at' => $now];
        }
        $this->db->table('categories')->insertBatch($rows);
    }
}
