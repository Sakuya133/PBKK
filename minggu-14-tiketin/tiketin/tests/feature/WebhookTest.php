<?php

namespace Tests\Feature;

use App\Models\BookingModel;
use Tests\Support\TiketinTestCase;

/**
 * Keamanan webhook pembayaran: tanda tangan, replay, nominal, transisi status.
 * @internal
 */
final class WebhookTest extends TiketinTestCase
{
    private function siap(): array
    {
        $c = $this->pengguna('customer');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $booking = $this->pesan($c, $event, $tiket, 1);
        $payment = $this->pilihMetode($c, $booking);

        return [$booking, $payment, $tiket];
    }

    public function testTandaTanganSalahDitolak(): void
    {
        [$booking, $payment, $tiket] = $this->siap();
        $hasil = $this->webhook($this->payloadLunas($payment), str_repeat('a', 64));
        $hasil->assertStatus(401);
        $this->assertSame('pending', $this->baris('bookings', $booking['id'])['status']);
        $this->assertSame('pending', $this->baris('payments', $payment['id'])['payment_status']);
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['sold_qty']);
        $log = db_connect()->table('payment_logs')->get()->getRowArray();
        $this->assertSame(0, (int) $log['signature_valid'], 'penolakan dicatat di payment_logs');
    }

    public function testTandaTanganKosongDanTanpaHeaderDitolak(): void
    {
        [$booking, $payment] = $this->siap();
        $this->webhook($this->payloadLunas($payment), '')->assertStatus(401);
        // tanda tangan dihitung dari body lain (body diubah setelah ditandatangani)
        $asli = json_encode($this->payloadLunas($payment));
        $ttd = hash_hmac('sha256', $asli, config('Tiketin')->webhookSecret);
        $diubah = $this->payloadLunas($payment);
        $diubah['amount'] = 1;
        $this->webhook($diubah, $ttd)->assertStatus(401);
        $this->assertSame('pending', $this->baris('bookings', $booking['id'])['status']);
    }

    public function testEventGandaTidakDiprosesDuaKali(): void
    {
        [$booking, $payment, $tiket] = $this->siap();
        $payload = $this->payloadLunas($payment, 'evt_sama_001');

        $pertama = $this->webhook($payload);
        $pertama->assertStatus(200);
        $this->assertSame('processed', json_decode($pertama->getJSON(), true)['status']);

        $kedua = $this->webhook($payload); // gateway mengirim ulang event yang sama
        $kedua->assertStatus(200);
        $this->assertSame('duplicate', json_decode($kedua->getJSON(), true)['status']);

        $kini = $this->baris('ticket_categories', $tiket['id']);
        $this->assertSame(1, (int) $kini['sold_qty'], 'terjual tetap 1');
        $this->assertSame(1, db_connect()->table('e_tickets')->countAllResults(), 'e-ticket tidak dobel');
        $this->assertSame(1, db_connect()->table('activity_logs')->where('activity', 'pembayaran_lunas')->countAllResults());
    }

    public function testEventBerbedaUntukPembayaranYangSudahLunasDitolak(): void
    {
        [$booking, $payment, $tiket] = $this->siap();
        $this->webhook($this->payloadLunas($payment, 'evt_a'))->assertStatus(200);
        $hasil = $this->webhook($this->payloadLunas($payment, 'evt_b')); // event_id baru, pembayaran sama
        $hasil->assertStatus(409);
        $this->assertSame(1, (int) $this->baris('ticket_categories', $tiket['id'])['sold_qty']);
        $this->assertSame(1, db_connect()->table('e_tickets')->countAllResults());
    }

    public function testNominalBerbedaDitolak(): void
    {
        [$booking, $payment, $tiket] = $this->siap();
        $payload = $this->payloadLunas($payment);
        $payload['amount'] = (float) $payment['amount'] - 1000;
        $hasil = $this->webhook($payload);
        $hasil->assertStatus(422);
        $this->assertSame('pending', $this->baris('bookings', $booking['id'])['status']);
        $this->assertSame(0, db_connect()->table('e_tickets')->countAllResults());
        $this->assertStringContainsString('nominal', db_connect()->table('payment_logs')->get()->getRowArray()['result']);
    }

    public function testReferensiTidakDikenalDitolak(): void
    {
        $this->siap();
        $hasil = $this->webhook(['event_id' => 'evt_x', 'type' => 'payment.paid', 'payment_reference' => 'PAY-TIDAKADA', 'amount' => 1000]);
        $hasil->assertStatus(404);
    }

    public function testPayloadTidakLengkapDitolak(): void
    {
        $this->siap();
        $this->webhook(['type' => 'payment.paid'])->assertStatus(400);
    }

    public function testPembayaranSetelahBatasWaktuDitolak(): void
    {
        [$booking, $payment, $tiket] = $this->siap();
        db_connect()->table('bookings')->where('id', $booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);

        $hasil = $this->webhook($this->payloadLunas($payment));
        $hasil->assertStatus(409);
        $this->assertSame('expired', $this->baris('bookings', $booking['id'])['status']);
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['sold_qty']);
        $this->assertSame(0, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);
        $this->assertSame(0, db_connect()->table('e_tickets')->countAllResults());
    }

    public function testCallbackGagalMengubahPembayaranMenjadiFailed(): void
    {
        [$booking, $payment] = $this->siap();
        $payload = $this->payloadLunas($payment);
        $payload['type'] = 'payment.failed';
        $this->webhook($payload)->assertStatus(200);
        $this->assertSame('failed', $this->baris('payments', $payment['id'])['payment_status']);
        $this->assertSame('pending', $this->baris('bookings', $booking['id'])['status'], 'booking masih bisa dibayar ulang sampai batas waktu');
    }

    public function testWebhookBebasCsrfTetapButuhTandaTangan(): void
    {
        [$booking, $payment] = $this->siap();
        $this->tanpaCsrf = true; // tidak ada token CSRF, seperti gateway sungguhan
        $this->webhook($this->payloadLunas($payment))->assertStatus(200);
        $this->assertSame('paid', $this->baris('bookings', $booking['id'])['status']);
    }

    public function testSimulatorGatewayTidakBisaDipakaiOrangLain(): void
    {
        [$booking, $payment] = $this->siap();
        $lain = $this->pengguna('customer');
        $this->harus404(fn () => $this->sebagai($lain)->call('get', 'gateway/' . $payment['payment_reference']));
        $this->harus404(fn () => $this->sebagai($lain)->call('post', 'gateway/' . $payment['payment_reference'] . '/pay'));
        $this->assertSame('pending', $this->baris('bookings', $booking['id'])['status']);
    }
}
