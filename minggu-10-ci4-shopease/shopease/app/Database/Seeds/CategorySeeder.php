<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach (ShopData::categories() as $slug => [$nama, $deskripsi, $ikon]) {
            $rows[] = [
                'name' => $nama, 'slug' => $slug, 'description' => $deskripsi, 'icon' => $ikon,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        $this->db->table('categories')->insertBatch($rows);
    }
}
