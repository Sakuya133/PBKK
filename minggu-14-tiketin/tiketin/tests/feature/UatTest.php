<?php

namespace Tests\Feature;

use Tests\Support\TiketinTestCase;

/**
 * 10 skenario UAT dari PRD TIKETIN (nomor dan teks hasil sama dengan dokumen).
 * @internal
 */
final class UatTest extends TiketinTestCase
{
    // UAT 1: Customer registrasi -> Akun berhasil dibuat
    public function testUat01CustomerRegistrasi(): void
    {
        $hasil = $this->call('post', 'auth/register', [
            'name' => 'Customer Baru', 'email' => 'baru@uji.test', 'phone' => '081200001111', 'password' => 'Rahasia123', 'password_confirm' => 'Rahasia123',
        ]);
        $hasil->assertRedirectTo(site_url('login'));
        $hasil->assertSessionHas('success');
        $this->assertStringContainsString('Akun berhasil dibuat', session('success'));

        $user = db_connect()->table('users u')->select('u.*, r.role_name')->join('roles r', 'r.id = u.role_id')->where('u.email', 'baru@uji.test')->get()->getRowArray();
        $this->assertNotNull($user);
        $this->assertSame('customer', $user['role_name']);
        $this->assertTrue(password_verify('Rahasia123', $user['password']), 'password harus tersimpan sebagai hash');
        $this->assertStringNotContainsString('Rahasia123', $user['password']);
    }

    // UAT 2: Customer login -> Berhasil masuk dashboard
    public function testUat02CustomerLogin(): void
    {
        $this->pengguna('customer', 'budi@uji.test');
        $hasil = $this->call('post', 'auth/login', ['email' => 'budi@uji.test', 'password' => 'Password123']);
        $hasil->assertRedirectTo(site_url('customer/dashboard'));
        $this->assertStringContainsString('Berhasil masuk', session('success'));
        $this->assertTrue((bool) session('logged_in'));

        $dashboard = $this->withSession(session()->get())->call('get', 'customer/dashboard');
        $dashboard->assertOK();
    }

    // UAT 3: Admin menambah acara -> Acara tersimpan
    public function testUat03AdminMenambahAcara(): void
    {
        $admin = $this->pengguna('admin');
        $organizer = $this->pengguna('organizer');
        db_connect()->table('event_categories')->insert(['category_name' => 'Seminar', 'description' => 'uji']);
        $kategori = (int) db_connect()->insertID();

        $hasil = $this->sebagai($admin)->call('post', 'admin/events/create', [
            'organizer_id' => $organizer['id'], 'category_id' => $kategori, 'event_name' => 'Seminar Uji Admin', 'description' => 'Deskripsi',
            'event_date' => date('Y-m-d', strtotime('+20 days')), 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'Aula', 'address' => 'Jl. Uji 1', 'status' => 'published',
        ]);
        $event = db_connect()->table('events')->where('event_name', 'Seminar Uji Admin')->get()->getRowArray();
        $this->assertNotNull($event);
        $hasil->assertRedirectTo(site_url('admin/events/' . $event['id']));
        $this->assertStringContainsString('Acara tersimpan', session('success'));
        $this->assertSame('seminar-uji-admin', $event['slug']);
        $this->assertSame((string) $organizer['id'], (string) $event['organizer_id']);
    }

    // UAT 4: Customer memesan tiket -> Booking terbentuk
    public function testUat04CustomerMemesanTiket(): void
    {
        $customer = $this->pengguna('customer');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event, ['price' => 100000]);

        $booking = $this->pesan($customer, $event, $tiket, 2);
        $this->assertNotNull($booking, 'booking harus terbentuk');
        $this->assertSame('pending', $booking['status']);
        $this->assertStringContainsString('Booking terbentuk', session('success'));
        $this->assertEquals(205000, $booking['total_amount'], '2 x 100000 + biaya admin 5000');
        $this->assertSame(2, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty'], 'stok ditahan sebagai reserved');
        $this->assertGreaterThan(date('Y-m-d H:i:s'), $booking['expired_at']);
    }

    // UAT 5: Customer membayar -> Status menjadi Paid setelah verifikasi
    public function testUat05CustomerMembayar(): void
    {
        $customer = $this->pengguna('customer');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $booking = $this->pesan($customer, $event, $tiket, 1);
        $payment = $this->pilihMetode($customer, $booking, 'virtual_account');
        $this->assertSame('pending', $payment['payment_status']);

        // verifikasi: callback gateway bertanda tangan sah
        $hasil = $this->webhook($this->payloadLunas($payment));
        $hasil->assertStatus(200);
        $this->assertSame('paid', $this->baris('payments', $payment['id'])['payment_status']);
        $this->assertSame('paid', $this->baris('bookings', $booking['id'])['status']);
        $tiketKini = $this->baris('ticket_categories', $tiket['id']);
        $this->assertSame(0, (int) $tiketKini['reserved_qty']);
        $this->assertSame(1, (int) $tiketKini['sold_qty']);
    }

    // UAT 6: Pembayaran kedaluwarsa -> Booking menjadi Expired dan stok dilepas
    public function testUat06PembayaranKedaluwarsa(): void
    {
        $customer = $this->pengguna('customer');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $booking = $this->pesan($customer, $event, $tiket, 3);
        $this->assertSame(3, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);

        // majukan waktu: batas bayar sudah lewat, lalu buka halaman pesanan (memicu pengecekan)
        db_connect()->table('bookings')->where('id', $booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
        $this->sebagai($customer)->call('get', 'customer/bookings/' . $booking['booking_code'])->assertOK();

        $this->assertSame('expired', $this->baris('bookings', $booking['id'])['status']);
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty'], 'stok dilepas');
    }

    // UAT 7: Sistem membuat e-ticket -> QR Code tersedia
    public function testUat07ETicketDanQr(): void
    {
        $customer = $this->pengguna('customer');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        [$booking] = $this->pesanLunas($customer, $event, $tiket, 2);

        $eticket = db_connect()->table('e_tickets e')->join('booking_items i', 'i.id = e.booking_item_id')->where('i.booking_id', $booking['id'])->get()->getResultArray();
        $this->assertCount(2, $eticket, 'satu e-ticket per peserta');
        foreach ($eticket as $t) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $t['qr_token'], 'token QR 16 byte acak dalam heksadesimal');
            $this->assertSame('valid', $t['status']);
        }
        $this->assertNotSame($eticket[0]['qr_token'], $eticket[1]['qr_token']);

        $halaman = $this->sebagai($customer)->call('get', 'customer/tickets/' . $eticket[0]['ticket_code']);
        $halaman->assertOK();
        $this->assertStringContainsString('data:image/png;base64,', $halaman->response()->getBody(), 'QR Code tampil sebagai gambar PNG');

        $pdf = $this->sebagai($customer)->call('get', 'customer/tickets/' . $eticket[0]['ticket_code'] . '/pdf');
        $pdf->assertOK();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());
    }

    // UAT 8: Petugas scan tiket valid -> Check-in berhasil
    public function testUat08PetugasScanTiketValid(): void
    {
        [$petugas, $event, $eticket] = $this->siapkanCheckin();

        $hasil = $this->sebagai($petugas)->call('post', 'officer/checkin/scan', ['event_id' => $event['id'], 'code' => $eticket['qr_token']]);
        $hasil->assertOK();
        $json = json_decode($hasil->getJSON(), true);
        $this->assertSame('hijau', $json['warna']);
        $this->assertSame('Check-in berhasil', $json['judul']);
        $this->assertSame('used', $this->baris('e_tickets', $eticket['id'])['status']);
        $ci = db_connect()->table('check_ins')->where('e_ticket_id', $eticket['id'])->get()->getRowArray();
        $this->assertSame('success', $ci['status']);
        $this->assertSame((string) $petugas['id'], (string) $ci['officer_id'], 'petugas tercatat');
    }

    // UAT 9: Petugas scan tiket yang sudah digunakan -> Sistem menolak
    public function testUat09PetugasScanTiketSudahDipakai(): void
    {
        [$petugas, $event, $eticket] = $this->siapkanCheckin();
        $this->sebagai($petugas)->call('post', 'officer/checkin/scan', ['event_id' => $event['id'], 'code' => $eticket['qr_token']]);

        $hasil = $this->sebagai($petugas)->call('post', 'officer/checkin/scan', ['event_id' => $event['id'], 'code' => $eticket['qr_token']]);
        $json = json_decode($hasil->getJSON(), true);
        $this->assertSame('kuning', $json['warna']);
        $this->assertSame('Tiket sudah dipakai', $json['judul']);
        $this->assertSame(1, db_connect()->table('check_ins')->where('e_ticket_id', $eticket['id'])->where('status', 'success')->countAllResults(), 'hanya satu check-in sukses');
        $this->assertSame(1, db_connect()->table('check_ins')->where('e_ticket_id', $eticket['id'])->where('status', 'rejected')->countAllResults());
    }

    // UAT 10: Admin mencetak laporan -> PDF berhasil diunduh
    public function testUat10AdminMencetakLaporan(): void
    {
        $admin = $this->pengguna('admin');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $this->pesanLunas($this->pengguna('customer'), $event, $tiket, 2);

        foreach (['acara', 'penjualan', 'transaksi', 'pendapatan', 'kategori', 'peserta', 'kehadiran'] as $jenis) {
            $pdf = $this->sebagai($admin)->call('get', 'admin/reports/pdf', ['jenis' => $jenis]);
            $pdf->assertOK();
            $pdf->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $pdf->response()->getBody(), 'laporan ' . $jenis);
            $this->assertStringContainsString('attachment', $pdf->response()->getHeaderLine('Content-Disposition'));
        }
        $xlsx = $this->sebagai($admin)->call('get', 'admin/reports/xlsx', ['jenis' => 'penjualan']);
        $xlsx->assertOK();
        $this->assertStringStartsWith('PK', $xlsx->response()->getBody(), 'berkas xlsx adalah arsip zip');
    }

    // siapkan: acara, petugas yang ditugaskan, dan satu e-ticket valid
    private function siapkanCheckin(): array
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $petugas = $this->pengguna('officer');
        db_connect()->table('event_officers')->insert(['event_id' => $event['id'], 'officer_id' => $petugas['id'], 'assigned_at' => date('Y-m-d H:i:s')]);
        [$booking] = $this->pesanLunas($this->pengguna('customer'), $event, $tiket, 1);
        $eticket = db_connect()->table('e_tickets e')->join('booking_items i', 'i.id = e.booking_item_id')->where('i.booking_id', $booking['id'])->get()->getRowArray();

        return [$petugas, $event, $eticket];
    }
}
