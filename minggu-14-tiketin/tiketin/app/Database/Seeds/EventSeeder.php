<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

// kategori acara, 9 acara fiktif, kategori tiket, dan penugasan petugas
class EventSeeder extends Seeder
{
    public function run()
    {
        $sekarang = date('Y-m-d H:i:s');

        // kategori acara
        $idKategori = [];
        foreach (TiketinData::eventCategories() as $i => [$nama, $deskripsi]) {
            $this->db->table('event_categories')->insert(['category_name' => $nama, 'description' => $deskripsi]);
            $idKategori[$i] = (int) $this->db->insertID();
        }

        // peta email -> id user
        $idUser = [];
        foreach ($this->db->table('users')->get()->getResultArray() as $u) {
            $idUser[$u['email']] = (int) $u['id'];
        }

        foreach (TiketinData::events() as $e) {
            $tanggal = date('Y-m-d', strtotime('+' . $e['hari'] . ' days'));
            $this->db->table('events')->insert([
                'organizer_id' => $idUser[$e['organizer']], 'category_id' => $idKategori[$e['kategori']],
                'event_name' => $e['nama'], 'slug' => $e['slug'], 'description' => $e['deskripsi'],
                'poster' => 'seed-' . $e['slug'] . '.jpg', 'event_date' => $tanggal,
                'start_time' => $e['mulai'] . ':00', 'end_time' => $e['selesai'] . ':00',
                'venue' => $e['tempat'], 'address' => $e['alamat'], 'status' => $e['status'],
                'created_at' => $sekarang, 'updated_at' => $sekarang,
            ]);
            $idEvent = (int) $this->db->insertID();

            // kategori tiket
            foreach ($e['tiket'] as [$nama, $harga, $kuota, $maks, $mulaiJual, $selesaiJual]) {
                $akhir = $selesaiJual === null ? $tanggal . ' 23:59:00' : date('Y-m-d 23:59:00', strtotime(($selesaiJual >= 0 ? '+' : '') . $selesaiJual . ' days'));
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $idEvent, 'ticket_name' => $nama, 'price' => $harga, 'quota' => $kuota,
                    'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => $maks,
                    'sale_start' => date('Y-m-d 00:00:00', strtotime(($mulaiJual >= 0 ? '+' : '') . $mulaiJual . ' days')),
                    'sale_end' => $akhir, 'status' => 'active', 'created_at' => $sekarang, 'updated_at' => $sekarang,
                ]);
            }

            // petugas yang ditugaskan
            foreach ($e['petugas'] as $email) {
                $this->db->table('event_officers')->insert(['event_id' => $idEvent, 'officer_id' => $idUser[$email], 'assigned_at' => $sekarang]);
            }
        }
    }
}
