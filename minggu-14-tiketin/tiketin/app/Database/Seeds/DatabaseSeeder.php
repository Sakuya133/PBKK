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
        $this->call('EventSeeder');
        // transaksi contoh (lunas, pending, kedaluwarsa, check-in) ditambahkan di TransactionSeeder
        if (class_exists(\App\Database\Seeds\TransactionSeeder::class)) {
            $this->call('TransactionSeeder');
        }
    }
}
