<?php

namespace Tests\Feature;

use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\TiketinTestCase;

/**
 * Perintah `php spark tiketin:expire`.
 * @internal
 */
final class PerintahExpireTest extends TiketinTestCase
{
    use StreamFilterTrait;

    public function testPerintahMengedaluwarsakanBookingDanMelepasStok(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $c = $this->pengguna('customer');
        $lama = $this->pesan($c, $event, $tiket, 2);
        $baru = $this->pesan($c, $event, $tiket, 1);
        $this->pilihMetode($c, $lama);
        db_connect()->table('bookings')->where('id', $lama['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-2 minutes'))]);

        command('tiketin:expire');

        $this->assertStringContainsString('1 booking dikedaluwarsakan', $this->getStreamFilterBuffer());
        $this->assertSame('expired', $this->baris('bookings', $lama['id'])['status']);
        $this->assertSame('pending', $this->baris('bookings', $baru['id'])['status']);
        $this->assertSame('expired', db_connect()->table('payments')->where('booking_id', $lama['id'])->get()->getRowArray()['payment_status']);
        $this->assertSame(1, (int) $this->baris('ticket_categories', $tiket['id'])['reserved_qty']);
    }
}
