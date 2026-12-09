<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** Seeder utama: memanggil seeder kategori lalu produk. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);
        $this->call(ProductSeeder::class);
    }
}
