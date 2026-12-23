<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

// empat peran sesuai PRD bagian 3
class RoleSeeder extends Seeder
{
    public function run()
    {
        $this->db->table('roles')->insertBatch([
            ['role_name' => 'admin', 'description' => 'Super Admin: akses penuh pengguna, acara, transaksi, konfigurasi, laporan'],
            ['role_name' => 'organizer', 'description' => 'Event Organizer: mengelola acara, tiket, peserta, dan laporan acaranya'],
            ['role_name' => 'officer', 'description' => 'Ticket Officer: memindai dan memvalidasi tiket di acara yang ditugaskan'],
            ['role_name' => 'customer', 'description' => 'Customer: mencari acara, memesan tiket, membayar, mengunduh e-ticket'],
        ]);
    }
}
