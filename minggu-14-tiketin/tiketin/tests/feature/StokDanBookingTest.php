<?php

namespace Tests\Feature;

use App\Models\BookingModel;
use Tests\Support\TiketinTestCase;

/**
 * Aturan stok dan booking: tidak boleh oversell, harga dihitung server, pelepasan stok.
 * @internal
 */
final class StokDanBookingTest extends TiketinTestCase
{
    public function testStokTidakBisaOversellDuaBookingUntukSisaTerakhir(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event, ['quota' => 1]); // sisa terakhir
        $a = $this->pengguna('customer');
        $b = $this->pengguna('customer');

        $bookingA = $this->pesan($a, $event, $tiket, 1);
        $bookingB = $this->pesan($b, $event, $tiket, 1);

        $this->assertNotNull($bookingA, 'pemesan pertama berhasil');
        $this->assertNull($bookingB, 'pemesan kedua gagal, tidak ada booking terbentuk');
        $this->assertStringContainsString('sudah habis', session('error'));
        $kini = $this->baris('ticket_categories', $tiket['id']);
        $this->assertSame(1, (int) $kini['reserved_qty']);
        $this->assertLessThanOrEqual((int) $kini['quota'], (int) $kini['reserved_qty'] + (int) $kini['sold_qty']);
    }

    public function testPesananMelebihiSisaDitolakDanStokTidakBerubah(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event, ['quota' => 3]);
        $booking = $this->pesan($this->pengguna('customer'), $event, $tiket, 4);
        // 4 melebihi sisa 3 (max per pesanan 5, jadi yang menolak adalah stok)
        $this->assertNull($booking);
        $this->assertStringContainsString('tinggal 3', session('error'));
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);
    }

    public function testConstraintDatabaseMenolakStokMelebihiKuota(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event, ['quota' => 2]);
        $this->expectException(\CodeIgniter\Database\Exceptions\DatabaseException::class);
        // lapisan terakhir: CHECK (reserved_qty + sold_qty <= quota)
        db_connect()->query('UPDATE ticket_categories SET reserved_qty = 3 WHERE id = ?', [$tiket['id']]);
    }

    public function testHargaDariBrowserDiabaikan(): void
    {
        $customer = $this->pengguna('customer');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event, ['price' => 100000]);

        $booking = $this->pesan($customer, $event, $tiket, 1, [
            'price' => '1', 'total_amount' => '1', 'subtotal' => '1', 'unit_price' => [$tiket['id'] => '1'], 'admin_fee' => '0',
        ]);
        $this->assertNotNull($booking);
        $this->assertEquals(105000, $booking['total_amount'], 'harga 100000 + biaya admin 5000 dari server');
        $this->assertEquals(100000, $booking['subtotal']);
        $item = db_connect()->table('booking_items')->where('booking_id', $booking['id'])->get()->getRowArray();
        $this->assertEquals(100000, $item['unit_price']);
    }

    public function testBatasMaksimalPerPesananDitolak(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event, ['max_per_order' => 2, 'quota' => 20]);
        $this->assertNull($this->pesan($this->pengguna('customer'), $event, $tiket, 3));
        $this->assertStringContainsString('Maksimal 2', session('error'));
    }

    public function testTiketDiLuarPeriodeJualDitolak(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $selesai = $this->tiket($event, ['ticket_name' => 'Lama', 'sale_end' => date('Y-m-d H:i:s', strtotime('-1 hour'))]);
        $belum = $this->tiket($event, ['ticket_name' => 'Nanti', 'sale_start' => date('Y-m-d H:i:s', strtotime('+1 day'))]);
        $nonaktif = $this->tiket($event, ['ticket_name' => 'Mati', 'status' => 'inactive']);
        $c = $this->pengguna('customer');
        foreach ([$selesai, $belum, $nonaktif] as $t) {
            $this->assertNull($this->pesan($c, $event, $t, 1), $t['ticket_name']);
            $this->assertStringContainsString('tidak dijual', session('error'));
        }
    }

    public function testDataPembeliDanPesertaWajibDiisi(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $c = $this->pengguna('customer');
        $this->sebagai($c)->call('post', 'customer/bookings', ['event_slug' => $event['slug'], 'qty' => [$tiket['id'] => 1], 'attendees' => [$tiket['id'] => ['']], 'buyer_name' => '', 'buyer_email' => 'bukan-email', 'buyer_phone' => '1']);
        $this->assertSame(0, db_connect()->table('bookings')->countAllResults());
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);
    }

    public function testBookingKedaluwarsaMelepasStokLewatModel(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $c = $this->pengguna('customer');
        $b1 = $this->pesan($c, $event, $tiket, 2);
        $b2 = $this->pesan($c, $event, $tiket, 1);
        $this->assertSame(3, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);

        // b1 lewat batas bayar, b2 belum
        db_connect()->table('bookings')->where('id', $b1['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-5 minutes'))]);
        $this->assertSame(1, (new BookingModel())->expireOld());

        $this->assertSame('expired', $this->baris('bookings', $b1['id'])['status']);
        $this->assertSame('pending', $this->baris('bookings', $b2['id'])['status']);
        $this->assertSame(1, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty'], 'hanya stok b1 yang dilepas');

        // dijalankan lagi: tidak melepas stok dua kali
        $this->assertSame(0, (new BookingModel())->expireOld());
        $this->assertSame(1, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);
    }

    public function testCustomerMembatalkanBookingMelepasStok(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $c = $this->pengguna('customer');
        $b = $this->pesan($c, $event, $tiket, 2);

        $this->sebagai($c)->call('post', 'customer/bookings/' . $b['booking_code'] . '/cancel');
        $this->assertSame('cancelled', $this->baris('bookings', $b['id'])['status']);
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);

        // membatalkan dua kali tidak mengurangi stok lagi
        $this->sebagai($c)->call('post', 'customer/bookings/' . $b['booking_code'] . '/cancel');
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);
    }

    public function testRefundMembatalkanTiketDanMengembalikanStok(): void
    {
        $admin = $this->pengguna('admin');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        [$booking] = $this->pesanLunas($this->pengguna('customer'), $event, $tiket, 2);
        $this->assertSame(2, (int) $this->baris('ticket_categories', $tiket['id'])['sold_qty']);

        $this->sebagai($admin)->call('post', 'admin/bookings/' . $booking['booking_code'] . '/refund');
        $this->assertSame('refunded', $this->baris('bookings', $booking['id'])['status']);
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['sold_qty']);
        $this->assertSame(0, db_connect()->table('e_tickets e')->join('booking_items i', 'i.id = e.booking_item_id')->where('i.booking_id', $booking['id'])->where('e.status', 'valid')->countAllResults());
    }

    public function testVerifikasiManualOlehAdminSajaDanOrganizerDitolak(): void
    {
        $event = $this->acara($organizer = $this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $c = $this->pengguna('customer');
        $b = $this->pesan($c, $event, $tiket, 1);
        $pay = $this->pilihMetode($c, $b, 'manual');
        $this->assertSame('pending', $pay['payment_status']);

        $this->sebagai($organizer)->call('post', 'admin/payments/verify/' . $pay['id'])->assertStatus(403);
        $this->assertSame('pending', $this->baris('payments', $pay['id'])['payment_status']);

        $this->sebagai($this->pengguna('admin'))->call('post', 'admin/payments/verify/' . $pay['id']);
        $this->assertSame('paid', $this->baris('payments', $pay['id'])['payment_status']);
        $this->assertSame('paid', $this->baris('bookings', $b['id'])['status']);
        $this->assertSame(1, db_connect()->table('e_tickets')->countAllResults());
    }
}
