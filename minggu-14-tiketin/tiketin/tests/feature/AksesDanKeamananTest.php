<?php

namespace Tests\Feature;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Security\Exceptions\SecurityException;
use Tests\Support\TiketinTestCase;

/**
 * Hak akses antar peran dan organizer, serta pengamanan umum (CSRF, XSS, SQL injection, login, upload).
 * @internal
 */
final class AksesDanKeamananTest extends TiketinTestCase
{
    private array $berkasSementara = [];

    protected function tearDown(): void
    {
        foreach ($this->berkasSementara as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    // ---------- organizer dibatasi ke acaranya sendiri ----------

    public function testOrganizerAcaraOrangLainMendapat404(): void
    {
        $o1 = $this->pengguna('organizer');
        $o2 = $this->pengguna('organizer');
        $milik1 = $this->acara($o1);
        $milik2 = $this->acara($o2);
        $tiket2 = $this->tiket($milik2);

        $this->sebagai($o1)->call('get', 'admin/events/' . $milik1['id'])->assertOK(); // acara sendiri boleh
        $this->harus404(fn () => $this->sebagai($o1)->call('get', 'admin/events/' . $milik2['id']), 'lihat');
        $this->harus404(fn () => $this->sebagai($o1)->call('get', 'admin/events/edit/' . $milik2['id']), 'edit form');
        $this->harus404(fn () => $this->sebagai($o1)->call('post', 'admin/events/update/' . $milik2['id'], ['event_name' => 'Dibajak']), 'update');
        $this->harus404(fn () => $this->sebagai($o1)->call('post', 'admin/events/delete/' . $milik2['id']), 'hapus');
        $this->harus404(fn () => $this->sebagai($o1)->call('post', 'admin/events/archive/' . $milik2['id']), 'arsip');
        $this->harus404(fn () => $this->sebagai($o1)->call('get', 'admin/events/' . $milik2['id'] . '/tickets/new'), 'tiket baru');
        $this->harus404(fn () => $this->sebagai($o1)->call('post', 'admin/events/' . $milik2['id'] . '/tickets/delete/' . $tiket2['id']), 'hapus tiket');
        $this->harus404(fn () => $this->sebagai($o1)->call('post', 'admin/events/' . $milik2['id'] . '/officers', ['officer_id' => $this->pengguna('officer')['id']]), 'petugas');

        $this->assertSame($milik2['event_name'], $this->baris('events', $milik2['id'])['event_name'], 'data tidak berubah');
        $this->assertNull($this->baris('events', $milik2['id'])['deleted_at']);
    }

    public function testOrganizerTidakMelihatBookingAcaraOrganizerLain(): void
    {
        $o1 = $this->pengguna('organizer');
        $o2 = $this->pengguna('organizer');
        $event2 = $this->acara($o2);
        $tiket2 = $this->tiket($event2);
        [$booking2] = $this->pesanLunas($this->pengguna('customer'), $event2, $tiket2, 1);

        $this->harus404(fn () => $this->sebagai($o1)->call('get', 'admin/bookings/' . $booking2['booking_code']));
        $daftar = $this->sebagai($o1)->call('get', 'admin/bookings');
        $this->assertStringNotContainsString($booking2['booking_code'], $daftar->response()->getBody());
        $this->sebagai($o2)->call('get', 'admin/bookings/' . $booking2['booking_code'])->assertOK();
        $this->sebagai($this->pengguna('admin'))->call('get', 'admin/bookings/' . $booking2['booking_code'])->assertOK();

        // laporan organizer 1 tidak memuat data organizer 2
        $laporan = $this->sebagai($o1)->call('get', 'admin/reports', ['jenis' => 'peserta']);
        $this->assertStringNotContainsString($booking2['booking_code'], $laporan->response()->getBody());
    }

    public function testCustomerTidakBisaMelihatBookingDanTiketOrangLain(): void
    {
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $pemilik = $this->pengguna('customer');
        $lain = $this->pengguna('customer');
        [$booking] = $this->pesanLunas($pemilik, $event, $tiket, 1);
        $kode = db_connect()->table('e_tickets')->get()->getRowArray()['ticket_code'];

        $this->harus404(fn () => $this->sebagai($lain)->call('get', 'customer/bookings/' . $booking['booking_code']), 'booking');
        $this->harus404(fn () => $this->sebagai($lain)->call('get', 'customer/tickets/' . $kode), 'tiket');
        $this->harus404(fn () => $this->sebagai($lain)->call('get', 'customer/tickets/' . $kode . '/pdf'), 'pdf');
        $this->harus404(fn () => $this->sebagai($lain)->call('post', 'customer/bookings/' . $booking['booking_code'] . '/cancel'), 'batal');
        $this->harus404(fn () => $this->sebagai($lain)->call('post', 'customer/bookings/' . $booking['booking_code'] . '/pay', ['payment_method' => 'qris']), 'bayar');
    }

    // ---------- peran ----------

    public function testHalamanAdminTertutupUntukPeranLain(): void
    {
        $halaman = ['admin/dashboard', 'admin/events', 'admin/bookings', 'admin/reports', 'admin/users', 'admin/activity-logs', 'admin/event-categories'];
        foreach ($halaman as $h) {
            $this->sebagai($this->pengguna('customer'))->call('get', $h)->assertStatus(403);
            $this->sebagai($this->pengguna('officer'))->call('get', $h)->assertStatus(403);
        }
        foreach (['admin/users', 'admin/activity-logs', 'admin/event-categories'] as $h) {
            $this->sebagai($this->pengguna('organizer'))->call('get', $h)->assertStatus(403);
            $this->sebagai($this->pengguna('admin'))->call('get', $h)->assertOK();
        }
    }

    public function testTamuDialihkanKeLogin(): void
    {
        foreach (['admin/dashboard', 'customer/bookings', 'customer/tickets', 'officer/checkin', 'profile'] as $h) {
            $this->call('get', $h)->assertRedirectTo(site_url('login?next=' . rawurlencode('/' . $h)));
        }
    }

    public function testAkunNonaktifTidakBisaMasukMeskiSesiMasihAda(): void
    {
        $c = $this->pengguna('customer');
        db_connect()->table('users')->where('id', $c['id'])->update(['status' => 'inactive']);
        $this->sebagai($c)->call('get', 'customer/dashboard')->assertRedirect();
    }

    public function testAdminTidakBisaMenonaktifkanAkunSendiri(): void
    {
        $admin = $this->pengguna('admin');
        $this->sebagai($admin)->call('post', 'admin/users/toggle/' . $admin['id']);
        $this->assertSame('active', $this->baris('users', $admin['id'])['status']);
    }

    // ---------- CSRF, XSS, SQL injection ----------

    public function testPostTanpaTokenCsrfDitolak(): void
    {
        $c = $this->pengguna('customer');
        $event = $this->acara($this->pengguna('organizer'));
        $tiket = $this->tiket($event);
        $this->tanpaCsrf = true;
        $this->expectException(SecurityException::class);
        $this->sebagai($c)->call('post', 'customer/bookings', ['event_slug' => $event['slug'], 'qty' => [$tiket['id'] => 1]]);
    }

    public function testNamaAcaraBerisiSkripDitampilkanSebagaiTeks(): void
    {
        $payload = '<script>alert("xss")</script>';
        $event = $this->acara($this->pengguna('organizer'), ['event_name' => $payload, 'description' => $payload]);
        $this->tiket($event);
        foreach (['events', 'events/' . $event['slug'], ''] as $h) {
            $badan = $this->call('get', $h)->response()->getBody();
            $this->assertStringNotContainsString($payload, $badan, 'skrip tidak boleh lolos mentah di /' . $h);
        }
        $this->assertStringContainsString('&lt;script&gt;', $this->call('get', 'events/' . $event['slug'])->response()->getBody());
    }

    public function testPencarianDenganSqlInjectionTidakMerusakHasil(): void
    {
        $this->acara($this->pengguna('organizer'), ['event_name' => 'Konser Rahasia']);
        $semua = $this->call('get', 'events')->response()->getBody();
        $this->assertStringContainsString('Konser Rahasia', $semua);

        $hasil = $this->call('get', 'events', ['q' => "' OR '1'='1"]);
        $hasil->assertOK();
        $this->assertStringNotContainsString('Konser Rahasia', $hasil->response()->getBody(), 'kutip tidak memperluas hasil pencarian');
        $this->assertSame(1, db_connect()->table('events')->countAllResults(), 'tabel tetap utuh');

        $hapus = $this->call('get', 'events', ['q' => "'; DROP TABLE events; --"]);
        $hapus->assertOK();
        $this->assertSame(1, db_connect()->table('events')->countAllResults());
    }

    // ---------- login ----------

    public function testLoginDenganSqlInjectionGagal(): void
    {
        $this->pengguna('customer', 'korban@uji.test');
        $hasil = $this->call('post', 'auth/login', ['email' => "korban@uji.test' OR '1'='1", 'password' => "' OR '1'='1"]);
        $hasil->assertRedirect();
        $this->assertSame('Email atau password salah.', session('error'));
        $this->assertNotTrue((bool) session('logged_in'));
    }

    public function testBatasPercobaanLoginMenahanBruteForce(): void
    {
        $this->pengguna('customer', 'target@uji.test');
        for ($i = 0; $i < 5; $i++) {
            $this->call('post', 'auth/login', ['email' => 'target@uji.test', 'password' => 'salah' . $i])->assertRedirect();
            $this->assertSame('Email atau password salah.', session('error'));
        }
        // percobaan ke-6 ditolak walaupun password benar
        $hasil = $this->call('post', 'auth/login', ['email' => 'target@uji.test', 'password' => 'Password123']);
        $hasil->assertRedirect();
        $this->assertStringContainsString('Terlalu banyak percobaan', session('error'));
        $this->assertNotTrue((bool) session('logged_in'));
    }

    public function testRegistrasiMenolakEmailGandaDanPasswordLemah(): void
    {
        $this->pengguna('customer', 'ada@uji.test');
        $this->call('post', 'auth/register', ['name' => 'Orang Baru', 'email' => 'ada@uji.test', 'phone' => '081200000000', 'password' => 'Rahasia123', 'password_confirm' => 'Rahasia123']);
        $this->assertSame(1, db_connect()->table('users')->where('email', 'ada@uji.test')->countAllResults());
        $this->call('post', 'auth/register', ['name' => 'Orang Baru', 'email' => 'lemah@uji.test', 'phone' => '081200000000', 'password' => '123', 'password_confirm' => '123']);
        $this->assertSame(0, db_connect()->table('users')->where('email', 'lemah@uji.test')->countAllResults());
    }

    public function testRegistrasiTidakBisaMemilihPeranSendiri(): void
    {
        $this->call('post', 'auth/register', ['name' => 'Penyusup', 'email' => 'penyusup@uji.test', 'phone' => '081200000000', 'password' => 'Rahasia123', 'password_confirm' => 'Rahasia123', 'role_id' => '1', 'role' => 'admin']);
        $peran = db_connect()->table('users u')->select('r.role_name')->join('roles r', 'r.id = u.role_id')->where('u.email', 'penyusup@uji.test')->get()->getRowArray();
        $this->assertSame('customer', $peran['role_name']);
    }

    // ---------- upload poster ----------

    private function berkas(string $isi, string $nama, string $mime): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'poster');
        file_put_contents($jalur, $isi);
        $this->berkasSementara[] = $jalur;

        // UploadedFile asli memeriksa is_uploaded_file(), yang pasti salah untuk berkas buatan tes.
        // Subkelas ini hanya melewati pemeriksaan itu, selebihnya (ukuran, isi, MIME) memakai kode asli.
        return new class ($jalur, $nama, $mime, filesize($jalur), UPLOAD_ERR_OK) extends UploadedFile {
            public function isValid(): bool
            {
                return $this->getError() === UPLOAD_ERR_OK;
            }
        };
    }

    public function testUploadFileTeksBerekstensiPngDitolak(): void
    {
        [$ok, $pesan] = simpan_poster($this->berkas("ini hanya teks biasa\n", 'palsu.png', 'image/png'));
        $this->assertFalse($ok);
        $this->assertStringContainsString('JPG, PNG, atau WEBP', $pesan);
    }

    public function testUploadSkripPhpBerkedokGambarDitolak(): void
    {
        [$ok] = simpan_poster($this->berkas('<?php system($_GET["c"]); ?>', 'shell.png', 'image/png'));
        $this->assertFalse($ok);
        // polyglot: header PNG asli diikuti kode PHP, hasilnya harus di-encode ulang sehingga kode hilang
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        [$ok2, $nama] = simpan_poster($this->berkas($png . '<?php echo "pwned"; ?>', 'polyglot.png', 'image/png'));
        $this->assertTrue($ok2);
        $disimpan = FCPATH . 'uploads/posters/' . $nama;
        $this->berkasSementara[] = $disimpan;
        $this->assertStringNotContainsString('<?php', (string) file_get_contents($disimpan), 'kode tersisip hilang setelah re-encode');
    }

    public function testUploadGambarAsliDisimpanDenganNamaAcak(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        [$ok, $nama] = simpan_poster($this->berkas($png, 'foto-liburan-pribadi.png', 'image/png'));
        $this->assertTrue($ok);
        $this->berkasSementara[] = FCPATH . 'uploads/posters/' . $nama;
        $this->assertMatchesRegularExpression('/^[0-9a-f]{24}\.png$/', $nama, 'nama asli tidak dipakai');
        $this->assertFileExists(FCPATH . 'uploads/posters/' . $nama);
        $this->assertSame('image/png', (new \finfo(FILEINFO_MIME_TYPE))->file(FCPATH . 'uploads/posters/' . $nama));
    }

    public function testUploadLebihDari2MbDitolak(): void
    {
        [$ok, $pesan] = simpan_poster($this->berkas(str_repeat('A', 2 * 1024 * 1024 + 10), 'besar.png', 'image/png'));
        $this->assertFalse($ok);
        $this->assertStringContainsString('2 MB', $pesan);
    }
}
