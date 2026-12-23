<?php

namespace Tests\Support;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Kelas dasar semua tes TIKETIN. Setiap tes memakai database test yang bersih
 * (migrasi dijalankan ulang) dengan data peran saja. Sisanya dibuat oleh tiap tes.
 */
abstract class TiketinTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait {
        call as private panggilDasar;
    }

    protected $namespace = 'App';
    protected $migrate   = true;
    protected $refresh   = true;
    protected $seed      = 'App\Database\Seeds\RoleSeeder';

    private static int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['tiketin', 'url']);
        cache()->clean(); // batas percobaan login disimpan di cache
    }

    // semua POST disertai token CSRF yang sah (filter CSRF tetap aktif di tes).
    // Gunakan $this->tanpaCsrf = true untuk menguji penolakan tanpa token.
    protected bool $tanpaCsrf = false;

    public function call(string $method, string $path, ?array $params = null)
    {
        if (strtolower($method) === 'post' && ! $this->tanpaCsrf) {
            $params = array_merge($params ?? [], [csrf_token() => service('security')->getHash()]);
        }

        // data form dari browser selalu berupa string
        if ($params !== null) {
            array_walk_recursive($params, static function (&$nilai) {
                $nilai = (string) $nilai;
            });
        }

        return $this->panggilDasar(strtoupper($method), $path, $params);
    }

    // buat pengguna langsung di database (password: Password123)
    protected function pengguna(string $peran = 'customer', ?string $email = null): array
    {
        self::$urut++;
        $db = db_connect();
        $roleId = (int) $db->table('roles')->where('role_name', $peran)->get()->getRowArray()['id'];
        $data = [
            'role_id' => $roleId, 'name' => ucfirst($peran) . ' Uji ' . self::$urut, 'email' => $email ?? $peran . self::$urut . '@uji.test',
            'phone' => '08120000' . str_pad((string) self::$urut, 4, '0', STR_PAD_LEFT), 'password' => password_hash('Password123', PASSWORD_BCRYPT, ['cost' => 4]),
            'status' => 'active', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ];
        $db->table('users')->insert($data);
        $data['id'] = (int) $db->insertID();
        $data['role'] = $peran;

        return $data;
    }

    // login sebagai pengguna: isi sesi seperti AuthController
    protected function sebagai(array $user)
    {
        return $this->withSession(['logged_in' => true, 'user_id' => $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']]);
    }

    // acara published 10 hari lagi, milik organizer
    protected function acara(array $organizer, array $ubah = []): array
    {
        self::$urut++;
        $db = db_connect();
        if (! $db->table('event_categories')->countAllResults()) {
            $db->table('event_categories')->insert(['category_name' => 'Seminar', 'description' => 'uji']);
        }
        $data = array_merge([
            'organizer_id' => $organizer['id'], 'category_id' => (int) $db->table('event_categories')->get()->getRowArray()['id'],
            'event_name' => 'Acara Uji ' . self::$urut, 'slug' => 'acara-uji-' . self::$urut, 'description' => 'Deskripsi uji',
            'poster' => null, 'event_date' => date('Y-m-d', strtotime('+10 days')), 'start_time' => '09:00:00', 'end_time' => '12:00:00',
            'venue' => 'Aula Uji', 'address' => 'Jl. Uji No. 1', 'status' => 'published',
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ], $ubah);
        $db->table('events')->insert($data);
        $data['id'] = (int) $db->insertID();

        return $data;
    }

    // kategori tiket yang sedang dijual
    protected function tiket(array $event, array $ubah = []): array
    {
        $db = db_connect();
        $data = array_merge([
            'event_id' => $event['id'], 'ticket_name' => 'Regular', 'price' => 100000, 'quota' => 10, 'reserved_qty' => 0, 'sold_qty' => 0,
            'max_per_order' => 5, 'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')), 'sale_end' => date('Y-m-d H:i:s', strtotime('+9 days')),
            'status' => 'active', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ], $ubah);
        $db->table('ticket_categories')->insert($data);
        $data['id'] = (int) $db->insertID();

        return $data;
    }

    // customer memesan lewat halaman checkout (alur sebenarnya). Mengembalikan baris booking terakhir.
    protected function pesan(array $customer, array $event, array $tiket, int $jumlah = 1, array $tambahan = []): ?array
    {
        $nama = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $nama[] = 'Peserta ' . ($i + 1);
        }
        $this->sebagai($customer)->call('post', 'customer/bookings', array_merge([
            'event_slug' => $event['slug'], 'qty' => [$tiket['id'] => $jumlah], 'attendees' => [$tiket['id'] => $nama],
            'buyer_name' => $customer['name'], 'buyer_email' => $customer['email'], 'buyer_phone' => $customer['phone'],
        ], $tambahan));

        return db_connect()->table('bookings')->where('user_id', $customer['id'])->orderBy('id', 'DESC')->get()->getRowArray();
    }

    // pilih metode pembayaran lewat gateway. Mengembalikan baris payment.
    protected function pilihMetode(array $customer, array $booking, string $metode = 'qris'): ?array
    {
        $this->sebagai($customer)->call('post', 'customer/bookings/' . $booking['booking_code'] . '/pay', ['payment_method' => $metode]);

        return db_connect()->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getRowArray();
    }

    // kirim callback gateway. $tandaTangan null = hitung tanda tangan yang benar.
    protected function webhook(array $payload, ?string $tandaTangan = null)
    {
        $body = json_encode($payload);
        $tandaTangan ??= hash_hmac('sha256', $body, config('Tiketin')->webhookSecret);

        return $this->withBody($body)->withHeaders(['X-Signature' => $tandaTangan, 'Content-Type' => 'application/json'])->call('post', 'webhooks/payment');
    }

    // payload callback lunas yang sah untuk satu pembayaran
    protected function payloadLunas(array $payment, ?string $idEvent = null): array
    {
        return ['event_id' => $idEvent ?? 'evt_' . bin2hex(random_bytes(6)), 'type' => 'payment.paid', 'payment_reference' => $payment['payment_reference'], 'amount' => (float) $payment['amount']];
    }

    // pesan, pilih metode, dan lunaskan lewat webhook. Mengembalikan [booking, payment].
    protected function pesanLunas(array $customer, array $event, array $tiket, int $jumlah = 1): array
    {
        $booking = $this->pesan($customer, $event, $tiket, $jumlah);
        $payment = $this->pilihMetode($customer, $booking);
        $this->webhook($this->payloadLunas($payment));

        return [db_connect()->table('bookings')->where('id', $booking['id'])->get()->getRowArray(), $payment];
    }

    // di mode testing, halaman 404 muncul sebagai PageNotFoundException
    protected function harus404(callable $aksi, string $pesan = ''): void
    {
        try {
            $aksi();
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            $this->assertTrue(true);

            return;
        }
        $this->fail('Seharusnya 404. ' . $pesan);
    }

    protected function baris(string $tabel, int $id): ?array
    {
        return db_connect()->table($tabel)->where('id', $id)->get()->getRowArray();
    }
}
