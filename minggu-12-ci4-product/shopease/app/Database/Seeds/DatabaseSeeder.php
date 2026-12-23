<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder utama: data awal HOL (kategori, produk), data contoh saya, lalu akun uji.
 * Urutan penting: id_category 1 sampai 3 dan id_product 1 sampai 2 harus sama dengan HOL.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);
        $this->call(ProductSeeder::class);
        $this->call(SampleDataSeeder::class);
        $this->call(UserSeeder::class);
    }
}
