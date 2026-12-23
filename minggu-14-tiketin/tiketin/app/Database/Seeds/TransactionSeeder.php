<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

// transaksi contoh: lunas, pending, kedaluwarsa, dibatalkan, dan sudah check-in
class TransactionSeeder extends Seeder
{
    private array $nama = ['Dewi Lestari Putri', 'Rani Kusuma', 'Budi Santoso', 'Maya Anggraini', 'Fajar Nugroho', 'Intan Permata', 'Agus Prasetyo', 'Lina Marlina', 'Yoga Pratama', 'Citra Ayu'];

    public function run()
    {
        helper('tiketin');
        $adminFee = (int) config('Tiketin')->adminFee;

        // booking lunas
        $b1 = $this->buat('customer1@tiketin.test', 'seminar-keamanan-siber-nusantara-2027', ['Regular' => 2], 'paid', 'virtual_account', '-1 day');
        $this->buat('customer2@tiketin.test', 'seminar-keamanan-siber-nusantara-2027', ['VIP' => 1], 'paid', 'ewallet', '-20 hours');
        $this->buat('customer3@tiketin.test', 'konser-senja-di-pantai', ['Festival' => 3], 'paid', 'qris', '-6 hours');
        $this->buat('customer1@tiketin.test', 'pentas-teater-anak-negeri', ['Balkon' => 2], 'paid', 'bank_transfer', '-3 hours');

        // acara yang sudah lewat: ada tiket yang sudah check-in
        $ds1 = $this->buat('customer1@tiketin.test', 'workshop-dasar-data-science', ['Peserta' => 3], 'paid', 'qris', '-9 days');
        $ds2 = $this->buat('customer2@tiketin.test', 'workshop-dasar-data-science', ['Peserta' => 2], 'paid', 'virtual_account', '-8 days');
        $this->checkIn($ds1, 2, 'officer1@tiketin.test', '-5 days 09:20');
        $this->checkIn($ds2, 1, 'officer1@tiketin.test', '-5 days 09:41');

        // booking pending (menunggu bayar) dan konfirmasi manual
        $this->buat('customer1@tiketin.test', 'workshop-ui-ux-untuk-pemula', ['Regular' => 1], 'pending', 'qris', 'now');
        $this->buat('customer2@tiketin.test', 'bootcamp-karier-mahasiswa', ['Peserta' => 1], 'pending', 'manual', 'now');

        // kedaluwarsa dan dibatalkan (stok tidak tertahan)
        $this->buat('customer2@tiketin.test', 'festival-kuliner-nusantara', ['Tiket Masuk' => 2], 'expired', 'virtual_account', '-3 hours');
        $this->buat('customer3@tiketin.test', 'pameran-seni-rupa-kontemporer', ['Umum' => 2], 'cancelled', 'ewallet', '-2 hours');

        // catatan callback gateway contoh
        $pay = $this->db->table('payments')->where('booking_id', $b1)->get()->getRowArray();
        $this->db->table('payment_logs')->insert([
            'payment_id' => $pay['id'], 'gateway_event_id' => 'evt_contoh_seed', 'payload' => json_encode(['event_id' => 'evt_contoh_seed', 'type' => 'payment.paid', 'payment_reference' => $pay['payment_reference'], 'amount' => (float) $pay['amount']]),
            'signature_valid' => 1, 'result' => 'diproses: lunas', 'received_at' => $pay['paid_at'], 'processed_at' => $pay['paid_at'],
        ]);
    }

    /**
     * Buat satu booking beserta item, pembayaran, e-ticket, dan penyesuaian stok.
     * $item: nama kategori tiket => jumlah. Mengembalikan id booking.
     */
    private function buat($emailUser, $slug, array $item, $status, $metode, $waktu)
    {
        $db = $this->db;
        $user = $db->table('users')->where('email', $emailUser)->get()->getRowArray();
        $event = $db->table('events')->where('slug', $slug)->get()->getRowArray();
        $dibuat = date('Y-m-d H:i:s', strtotime($waktu));
        $adminFee = (float) config('Tiketin')->adminFee;
        $batas = (int) config('Tiketin')->paymentTimeLimit;

        $subtotal = 0;
        $baris = [];
        foreach ($item as $namaTiket => $jumlah) {
            $t = $db->table('ticket_categories')->where('event_id', $event['id'])->where('ticket_name', $namaTiket)->get()->getRowArray();
            $subtotal += (float) $t['price'] * $jumlah;
            $baris[] = [$t, $jumlah];
        }
        $total = $subtotal + $adminFee;
        // pending: batas bayar masih berjalan. Expired: batas sudah lewat.
        $expired = $status === 'pending' ? date('Y-m-d H:i:s', strtotime('+' . $batas . ' minutes')) : date('Y-m-d H:i:s', strtotime($dibuat . ' +' . $batas . ' minutes'));

        $db->table('bookings')->insert([
            'booking_code' => kode_booking(), 'user_id' => $user['id'], 'event_id' => $event['id'],
            'buyer_name' => $user['name'], 'buyer_email' => $user['email'], 'buyer_phone' => $user['phone'],
            'booking_date' => $dibuat, 'subtotal' => $subtotal, 'admin_fee' => $adminFee, 'discount' => 0, 'total_amount' => $total,
            'status' => $status, 'expired_at' => $expired,
        ]);
        $idBooking = (int) $db->insertID();

        $urutNama = 0;
        $idItem = [];
        foreach ($baris as [$t, $jumlah]) {
            $peserta = [];
            for ($i = 0; $i < $jumlah; $i++) {
                $peserta[] = $i === 0 ? $user['name'] : $this->nama[($user['id'] + $urutNama++) % count($this->nama)];
            }
            $db->table('booking_items')->insert([
                'booking_id' => $idBooking, 'ticket_category_id' => $t['id'], 'quantity' => $jumlah, 'unit_price' => $t['price'],
                'subtotal' => (float) $t['price'] * $jumlah, 'attendees' => json_encode($peserta, JSON_UNESCAPED_UNICODE),
            ]);
            $idItem[] = [(int) $db->insertID(), $peserta, $t['id'], $jumlah];

            // stok: paid menambah sold, pending menahan reserved
            if ($status === 'paid') {
                $db->query('UPDATE ticket_categories SET sold_qty = sold_qty + ? WHERE id = ?', [$jumlah, $t['id']]);
            } elseif ($status === 'pending') {
                $db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$jumlah, $t['id']]);
            }
        }

        // pembayaran
        $statusBayar = ['paid' => 'paid', 'pending' => 'pending', 'expired' => 'expired', 'cancelled' => 'failed'][$status];
        $paidAt = $status === 'paid' ? date('Y-m-d H:i:s', strtotime($dibuat . ' +4 minutes')) : null;
        $db->table('payments')->insert([
            'booking_id' => $idBooking, 'payment_reference' => referensi_bayar(), 'payment_method' => $metode, 'amount' => $total,
            'payment_status' => $statusBayar, 'paid_at' => $paidAt, 'created_at' => $dibuat,
        ]);

        // e-ticket untuk booking lunas
        if ($status === 'paid') {
            foreach ($idItem as [$id, $peserta]) {
                foreach ($peserta as $namaPeserta) {
                    $db->table('e_tickets')->insert([
                        'booking_item_id' => $id, 'ticket_code' => kode_tiket(), 'attendee_name' => $namaPeserta, 'attendee_email' => $user['email'],
                        'qr_token' => token_qr(), 'status' => 'valid', 'issued_at' => $paidAt,
                    ]);
                }
            }
        }

        return $idBooking;
    }

    // tandai beberapa tiket pada booking sebagai sudah check-in
    private function checkIn($idBooking, $jumlah, $emailPetugas, $waktu)
    {
        $db = $this->db;
        $petugas = $db->table('users')->where('email', $emailPetugas)->get()->getRowArray();
        $tiket = $db->table('e_tickets e')->select('e.id')->join('booking_items i', 'i.id = e.booking_item_id')->where('i.booking_id', $idBooking)->orderBy('e.id')->limit($jumlah)->get()->getResultArray();
        foreach ($tiket as $n => $t) {
            $db->table('e_tickets')->where('id', $t['id'])->update(['status' => 'used']);
            $db->table('check_ins')->insert(['e_ticket_id' => $t['id'], 'officer_id' => $petugas['id'], 'checkin_time' => date('Y-m-d H:i:s', strtotime($waktu) + $n * 130), 'status' => 'success']);
        }
    }
}
