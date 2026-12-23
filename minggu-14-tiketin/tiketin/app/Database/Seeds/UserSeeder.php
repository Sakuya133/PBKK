<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

// akun demo untuk tiap peran (khusus development, password ada di README)
class UserSeeder extends Seeder
{
    public function run()
    {
        $peran = [];
        foreach ($this->db->table('roles')->get()->getResultArray() as $r) {
            $peran[$r['role_name']] = $r['id'];
        }
        $sekarang = date('Y-m-d H:i:s');
        foreach (TiketinData::users() as [$role, $nama, $email, $telepon]) {
            $this->db->table('users')->insert([
                'role_id' => $peran[$role], 'name' => $nama, 'email' => $email, 'phone' => $telepon,
                'password' => password_hash(TiketinData::PASSWORDS[$role], PASSWORD_DEFAULT),
                'status' => 'active', 'created_at' => $sekarang, 'updated_at' => $sekarang,
            ]);
        }
    }
}
