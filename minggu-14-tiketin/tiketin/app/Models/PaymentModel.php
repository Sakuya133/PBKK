<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['booking_id', 'payment_reference', 'payment_method', 'amount', 'payment_status', 'paid_at', 'created_at'];

    public const METODE = [
        'virtual_account' => 'Virtual Account',
        'qris'            => 'QRIS',
        'ewallet'         => 'E-Wallet',
        'bank_transfer'   => 'Transfer Bank',
        'manual'          => 'Konfirmasi Manual',
    ];

    // metode yang diproses lewat gateway simulator (sisanya diverifikasi admin)
    public const METODE_GATEWAY = ['virtual_account', 'qris', 'ewallet', 'bank_transfer'];

    /**
     * Tandai pembayaran LUNAS: dipakai webhook gateway dan verifikasi manual admin.
     * Semua langkah dalam satu transaksi: status payment, status booking, stok (reserved -> sold), dan pembuatan e-ticket.
     * Mengembalikan [berhasil, pesan].
     */
    public function bayarLunas($idPayment)
    {
        helper('tiketin');
        $db = $this->db;
        $db->transStart();

        // kunci baris payment dan booking supaya callback ganda tidak diproses dua kali
        $payment = $db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [(int) $idPayment])->getRowArray();
        if ($payment === null) {
            $db->transComplete();

            return [false, 'Pembayaran tidak ditemukan.'];
        }
        $booking = $db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [(int) $payment['booking_id']])->getRowArray();

        // hanya transisi pending -> paid yang sah
        if ($payment['payment_status'] !== 'pending' || $booking['status'] !== 'pending') {
            $db->transComplete();

            return [false, 'Transisi status tidak sah: pembayaran ' . $payment['payment_status'] . ', booking ' . $booking['status'] . '.'];
        }
        // pembayaran yang datang setelah batas bayar ditolak
        if ($booking['expired_at'] < date('Y-m-d H:i:s')) {
            $db->transComplete();

            return [false, 'Batas waktu pembayaran sudah lewat.'];
        }

        // pindahkan stok dari reserved ke sold
        $items = $db->table('booking_items')->where('booking_id', (int) $booking['id'])->orderBy('ticket_category_id')->get()->getResultArray();
        foreach ($items as $item) {
            $db->query('SELECT id FROM ticket_categories WHERE id = ? FOR UPDATE', [(int) $item['ticket_category_id']]);
            $db->query('UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0), sold_qty = sold_qty + ? WHERE id = ?',
                [(int) $item['quantity'], (int) $item['quantity'], (int) $item['ticket_category_id']]);
        }

        // ubah status
        $sekarang = date('Y-m-d H:i:s');
        $db->table('payments')->where('id', (int) $payment['id'])->update(['payment_status' => 'paid', 'paid_at' => $sekarang]);
        $db->table('bookings')->where('id', (int) $booking['id'])->update(['status' => 'paid']);

        // buat e-ticket: satu tiket per peserta, kode unik dan token QR acak
        foreach ($items as $item) {
            $nama = json_decode((string) $item['attendees'], true) ?: [];
            for ($i = 0; $i < (int) $item['quantity']; $i++) {
                $db->table('e_tickets')->insert([
                    'booking_item_id' => (int) $item['id'], 'ticket_code' => kode_tiket(), 'attendee_name' => $nama[$i] ?? $booking['buyer_name'],
                    'attendee_email' => $booking['buyer_email'], 'qr_token' => token_qr(), 'status' => 'valid', 'issued_at' => $sekarang,
                ]);
            }
        }
        $db->transComplete();
        if (! $db->transStatus()) {
            return [false, 'Gagal menyimpan pembayaran.'];
        }
        catat_log('pembayaran_lunas', 'Booking ' . $booking['booking_code'] . ' lunas (' . $payment['payment_reference'] . ')', 0);

        return [true, 'Pembayaran lunas dan e-ticket diterbitkan.'];
    }
}
