<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $idKategori = [];
        foreach ($this->db->table('categories')->get()->getResultArray() as $k) {
            $idKategori[$k['slug']] = (int) $k['id'];
        }

        $rows = [];
        foreach (ShopData::products() as [$kat, $nama, $slug, , $harga, $stok, $terjual, $status, $unggulan, $deskripsi]) {
            $rows[] = [
                'category_id' => $idKategori[$kat],
                'name'        => $nama,
                'slug'        => $slug,
                'description' => $deskripsi,
                'price'       => $harga,
                'stock'       => $stok,
                'sold_count'  => $terjual,
                'image'       => $slug . '.svg',
                'status'      => $status,
                'is_featured' => $unggulan,
                'created_at'  => date('Y-m-d H:i:s', strtotime($now) - (count(ShopData::products()) - count($rows)) * 3600), // produk terakhir di daftar = paling baru
                'updated_at'  => $now,
            ];
        }
        $this->db->table('products')->insertBatch($rows);
    }
}
