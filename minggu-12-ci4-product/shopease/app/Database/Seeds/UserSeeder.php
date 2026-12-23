<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Akun uji (khusus development). Password dibuat lewat password_hash.
 * Cara HOL (registrasi lalu UPDATE role) didokumentasikan di laporan.
 */
class UserSeeder extends Seeder
{
    public const ACCOUNTS = [
        ['Admin ShopEase', 'admin@shopease.test', 'Admin12345', 'admin', '081234567801'],
        ['Operator ShopEase', 'operator@shopease.test', 'Operator12345', 'operator', '081234567802'],
        ['Pelanggan Contoh', 'customer@shopease.test', 'Customer12345', 'customer', '081234567803'],
    ];

    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        foreach (self::ACCOUNTS as [$nama, $email, $password, $role, $telp]) {
            $this->db->table('users')->insert([
                'name'       => $nama,
                'email'      => $email,
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'role'       => $role,
                'phone'      => $telp,
                'address'    => 'Jl. Contoh Raya No. 10, Surabaya',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
