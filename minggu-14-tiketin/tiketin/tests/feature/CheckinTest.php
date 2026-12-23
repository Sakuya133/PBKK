<?php

namespace Tests\Feature;

use Tests\Support\TiketinTestCase;

/**
 * Check-in tiket: atomik, tidak bisa ganda, hanya petugas acara itu.
 * @internal
 */
final class CheckinTest extends TiketinTestCase
{
    private function siap(): array
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $petugas = $this->pengguna('officer');
        db_connect()->table('event_officers')->insert(['event_id' => $event['id'], 'officer_id' => $petugas['id'], 'assigned_at' => date('Y-m-d H:i:s')]);
        [$booking] = $this->pesanLunas($this->pengguna('customer'), $event, $tiket, 1);
        $eticket = db_connect()->table('e_tickets e')->join('booking_items i', 'i.id = e.booking_item_id')->where('i.booking_id', $booking['id'])->get()->getRowArray();

        return [$petugas, $event, $eticket, $booking];
    }

    private function scan(array $petugas, int $idEvent, string $kode): array
    {
        $hasil = $this->sebagai($petugas)->call('post', 'officer/checkin/scan', ['event_id' => $idEvent, 'code' => $kode]);

        return json_decode($hasil->getJSON(), true) + ['http' => $hasil->response()->getStatusCode()];
    }

    public function testTiketYangSamaDuaKaliKeduaDitolak(): void
    {
        [$petugas, $event, $eticket] = $this->siap();
        $pertama = $this->scan($petugas, $event['id'], $eticket['qr_token']);
        $kedua = $this->scan($petugas, $event['id'], $eticket['qr_token']);
        $ketiga = $this->scan($petugas, $event['id'], $eticket['ticket_code']); // lewat kode manual

        $this->assertSame('hijau', $pertama['warna']);
        $this->assertSame('kuning', $kedua['warna']);
        $this->assertSame('kuning', $ketiga['warna']);
        $this->assertSame(1, db_connect()->table('check_ins')->where('status', 'success')->countAllResults(), 'hanya satu check-in sukses');
        $this->assertSame(2, db_connect()->table('check_ins')->where('status', 'rejected')->countAllResults());
    }

    public function testUpdateAtomikHanyaSatuPermintaanYangMenang(): void
    {
        [, , $eticket] = $this->siap();
        $db = db_connect();
        // dua permintaan "bersamaan": keduanya sudah membaca status valid, lalu menjalankan UPDATE yang sama
        $db->query("UPDATE e_tickets SET status = 'used' WHERE id = ? AND status = 'valid'", [$eticket['id']]);
        $pertama = $db->affectedRows();
        $db->query("UPDATE e_tickets SET status = 'used' WHERE id = ? AND status = 'valid'", [$eticket['id']]);
        $kedua = $db->affectedRows();
        $this->assertSame(1, $pertama);
        $this->assertSame(0, $kedua, 'permintaan kedua tidak mengubah baris apa pun');
    }

    public function testKodeTidakDikenalDitolak(): void
    {
        [$petugas, $event] = $this->siap();
        foreach ([str_repeat('f', 32), 'TKT-TIDAKADA', 'abc', "' OR 1=1 --"] as $kode) {
            $hasil = $this->scan($petugas, $event['id'], $kode);
            $this->assertSame('merah', $hasil['warna'], $kode);
        }
        $this->assertSame(0, db_connect()->table('e_tickets')->where('status', 'used')->countAllResults());
    }

    public function testTiketAcaraLainDitolak(): void
    {
        [$petugas, $event, $eticket] = $this->siap();
        $lain = $this->acara($this->pengguna('organizer'));
        db_connect()->table('event_officers')->insert(['event_id' => $lain['id'], 'officer_id' => $petugas['id'], 'assigned_at' => date('Y-m-d H:i:s')]);
        $hasil = $this->scan($petugas, $lain['id'], $eticket['qr_token']); // petugas bertugas di kedua acara, tetapi tiket milik acara pertama
        $this->assertSame('merah', $hasil['warna']);
        $this->assertSame('Acara tidak sesuai', $hasil['judul']);
        $this->assertSame('valid', $this->baris('e_tickets', $eticket['id'])['status']);
    }

    public function testPetugasTidakDitugaskanDitolak(): void
    {
        [, $event, $eticket] = $this->siap();
        $luar = $this->pengguna('officer');
        $hasil = $this->scan($luar, $event['id'], $eticket['qr_token']);
        $this->assertSame(403, $hasil['http']);
        $this->assertSame('merah', $hasil['warna']);
        $this->assertSame('valid', $this->baris('e_tickets', $eticket['id'])['status']);
    }

    public function testTiketDariBookingYangDirefundDitolak(): void
    {
        [$petugas, $event, $eticket, $booking] = $this->siap();
        $this->sebagai($this->pengguna('admin'))->call('post', 'admin/bookings/' . $booking['booking_code'] . '/refund');
        $hasil = $this->scan($petugas, $event['id'], $eticket['qr_token']);
        $this->assertSame('merah', $hasil['warna']);
        $this->assertSame('cancelled', $this->baris('e_tickets', $eticket['id'])['status']);
    }

    public function testCustomerTidakBisaMemakaiHalamanCheckin(): void
    {
        [, $event, $eticket] = $this->siap();
        $customer = $this->pengguna('customer');
        $this->sebagai($customer)->call('post', 'officer/checkin/scan', ['event_id' => $event['id'], 'code' => $eticket['qr_token']])->assertStatus(403);
        $this->sebagai($customer)->call('get', 'officer/checkin')->assertStatus(403);
    }
}
