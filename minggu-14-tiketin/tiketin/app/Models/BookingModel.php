<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table         = 'bookings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['booking_code', 'user_id', 'event_id', 'buyer_name', 'buyer_email', 'buyer_phone', 'booking_date', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at'];

    // booking beserta nama acara, untuk daftar dan detail
    public function denganAcara()
    {
        return $this->select('bookings.*, events.event_name, events.slug, events.event_date, events.start_time, events.venue, events.organizer_id, events.poster')
            ->join('events', 'events.id = bookings.event_id');
    }

    /**
     * Tutup booking yang masih pending (dibatalkan customer atau kedaluwarsa) dan lepas stok yang dipesan.
     * $statusBaru: 'cancelled' atau 'expired'. Mengembalikan true bila benar-benar ditutup.
     */
    public function tutupBooking($idBooking, $statusBaru)
    {
        $db = $this->db;
        $db->transStart();

        // kunci baris booking supaya tidak diproses dua kali bersamaan
        $booking = $db->query('SELECT id, status FROM bookings WHERE id = ? FOR UPDATE', [(int) $idBooking])->getRowArray();
        if ($booking === null || $booking['status'] !== 'pending') {
            $db->transComplete();

            return false;
        }

        // kembalikan stok reserved untuk tiap item (kunci baris kategori tiket dulu)
        $items = $db->table('booking_items')->where('booking_id', (int) $idBooking)->orderBy('ticket_category_id')->get()->getResultArray();
        foreach ($items as $item) {
            $db->query('SELECT id FROM ticket_categories WHERE id = ? FOR UPDATE', [(int) $item['ticket_category_id']]);
            $db->query('UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0) WHERE id = ?', [(int) $item['quantity'], (int) $item['ticket_category_id']]);
        }

        // ubah status booking dan pembayaran yang masih pending
        $db->table('bookings')->where('id', (int) $idBooking)->update(['status' => $statusBaru]);
        $db->table('payments')->where('booking_id', (int) $idBooking)->where('payment_status', 'pending')
            ->update(['payment_status' => $statusBaru === 'expired' ? 'expired' : 'failed']);

        $db->transComplete();

        return $db->transStatus();
    }

    // semua booking pending yang lewat batas bayar dijadikan expired dan stoknya dilepas
    public function expireOld()
    {
        $ids = $this->db->table('bookings')->select('id')->where('status', 'pending')->where('expired_at <', date('Y-m-d H:i:s'))->get()->getResultArray();
        $jumlah = 0;
        foreach ($ids as $row) {
            if ($this->tutupBooking($row['id'], 'expired')) {
                $jumlah++;
            }
        }
        if ($jumlah > 0) {
            helper('tiketin');
            catat_log('booking_expired', $jumlah . ' booking melewati batas bayar dan dikembalikan stoknya', 0);
        }

        return $jumlah;
    }

    /**
     * Refund manual oleh admin: booking Paid menjadi Refunded, tiket dibatalkan, stok terjual dikurangi.
     * Ditolak bila ada tiket yang sudah dipakai check-in.
     */
    public function refund($idBooking)
    {
        $db = $this->db;
        $db->transStart();

        $booking = $db->query('SELECT id, status FROM bookings WHERE id = ? FOR UPDATE', [(int) $idBooking])->getRowArray();
        if ($booking === null || $booking['status'] !== 'paid') {
            $db->transComplete();

            return [false, 'Hanya booking berstatus Paid yang bisa direfund.'];
        }
        $terpakai = $db->query("SELECT COUNT(*) AS n FROM e_tickets e JOIN booking_items i ON i.id = e.booking_item_id WHERE i.booking_id = ? AND e.status = 'used'", [(int) $idBooking])->getRowArray();
        if ((int) $terpakai['n'] > 0) {
            $db->transComplete();

            return [false, 'Ada tiket yang sudah dipakai check-in, refund ditolak.'];
        }

        $items = $db->table('booking_items')->where('booking_id', (int) $idBooking)->orderBy('ticket_category_id')->get()->getResultArray();
        foreach ($items as $item) {
            $db->query('SELECT id FROM ticket_categories WHERE id = ? FOR UPDATE', [(int) $item['ticket_category_id']]);
            $db->query('UPDATE ticket_categories SET sold_qty = GREATEST(sold_qty - ?, 0) WHERE id = ?', [(int) $item['quantity'], (int) $item['ticket_category_id']]);
            $db->query("UPDATE e_tickets SET status = 'cancelled' WHERE booking_item_id = ?", [(int) $item['id']]);
        }
        $db->table('bookings')->where('id', (int) $idBooking)->update(['status' => 'refunded']);
        $db->table('payments')->where('booking_id', (int) $idBooking)->where('payment_status', 'paid')->update(['payment_status' => 'refunded']);
        $db->transComplete();

        return [$db->transStatus(), 'Refund dicatat.'];
    }
}
