<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

// seeder utama: peran, akun demo, kategori acara, acara dan tiket, transaksi contoh
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call('RoleSeeder');
        $this->call('UserSeeder');
        // acara dan transaksi contoh ditambahkan di SampleDataSeeder
        if (class_exists(\App\Database\Seeds\SampleDataSeeder::class)) {
            $this->call('SampleDataSeeder');
        }
    }
}
