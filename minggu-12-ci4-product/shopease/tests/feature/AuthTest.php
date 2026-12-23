<?php

namespace Tests\Feature;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use Tests\Support\ShopTestCase;

/**
 * Delapan skenario uji HOL bagian 12 beserta pengujian keamanan tambahan.
 *
 * @internal
 */
final class AuthTest extends ShopTestCase
{
    // ===== HOL bagian 12 =====

    public function testHol1RegistrasiBerhasil(): void
    {
        $hasil = $this->postCsrf('register', $this->validRegister());
        $hasil->assertRedirectTo(site_url('login'));
        $this->assertNotNull($this->userRow('budi@example.test'));
        $this->assertSame('customer', $this->userRow('budi@example.test')['role']);
    }

    public function testHol2EmailDuplikatDitolak(): void
    {
        $hasil = $this->postCsrf('register', $this->validRegister(['email' => 'customer@shopease.test']));
        $hasil->assertRedirectTo(site_url('register'));
        $this->assertSame('Email sudah terdaftar.', $_SESSION['errors']['email'] ?? null);
    }

    public function testHol3PasswordKurangDari8Ditolak(): void
    {
        $hasil = $this->postCsrf('register', $this->validRegister(['password' => 'abc123', 'password_confirm' => 'abc123']));
        $hasil->assertRedirectTo(site_url('register'));
        $this->assertSame('Password minimal 8 karakter.', $_SESSION['errors']['password'] ?? null);
        $this->assertNull($this->userRow('budi@example.test'));
    }

    public function testHol4KonfirmasiBedaDitolak(): void
    {
        $hasil = $this->postCsrf('register', $this->validRegister(['password_confirm' => 'lain12345']));
        $hasil->assertRedirectTo(site_url('register'));
        $this->assertSame('Konfirmasi password tidak sama.', $_SESSION['errors']['password_confirm'] ?? null);
    }

    public function testHol5LoginBenar(): void
    {
        $hasil = $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'Customer12345']);
        $hasil->assertRedirectTo(site_url('/'));
        $this->assertTrue($_SESSION['isLoggedIn']);
        $this->assertSame('customer', $_SESSION['role']);
    }

    public function testHol6LoginSalah(): void
    {
        $hasil = $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'salahsalah']);
        $hasil->assertRedirectTo(site_url('login'));
        $this->assertArrayNotHasKey('isLoggedIn', $_SESSION);
        $this->assertSame('Email atau password salah.', $_SESSION['error']);
    }

    public function testHol7LogoutMengakhiriSession(): void
    {
        $hasil = $this->asCustomer()->postCsrf('logout');
        $hasil->assertRedirectTo(site_url('login'));
        $this->assertArrayNotHasKey('isLoggedIn', $_SESSION);
        $this->assertArrayNotHasKey('user_id', $_SESSION);
        $this->assertSame(1, $this->logCount('logout'));            // tercatat sebelum session dihancurkan
    }

    public function testHol8HalamanTerlindungiTanpaLoginKeLogin(): void
    {
        foreach (['akun', 'admin', 'operator', 'akun/profil'] as $uri) {
            $hasil = $this->get($uri);
            $hasil->assertRedirect();
            $this->assertStringContainsString('/login', $hasil->getRedirectUrl(), $uri);
        }
        $this->assertSame('Silakan login terlebih dahulu.', $_SESSION['error']);
    }

    // ===== Tambahan =====

    public function testPasswordTersimpanSebagaiHash(): void
    {
        $this->postCsrf('register', $this->validRegister());
        $row = $this->userRow('budi@example.test');
        $this->assertNotSame('rahasia123', $row['password']);
        $this->assertStringStartsWith('$2y$', $row['password']);
        $this->assertTrue(password_verify('rahasia123', $row['password']));
    }

    public function testPhoneDanAddressDariFormTersimpan(): void
    {
        $this->postCsrf('register', $this->validRegister(['phone' => '0812-3456-7890', 'address' => 'Jl. Mawar 3']));
        $row = $this->userRow('budi@example.test');
        $this->assertSame('081234567890', $row['phone']);
        $this->assertSame('Jl. Mawar 3', $row['address']);
        $this->assertSame('Registrasi berhasil. Silakan login.', $_SESSION['success']);
    }

    public function testPesanValidasiRegistrasiSesuaiHol(): void
    {
        $this->postCsrf('register', ['name' => '', 'email' => '', 'password' => '', 'password_confirm' => '']);
        $this->assertSame([
            'name'             => 'Nama wajib diisi.',
            'email'            => 'Email wajib diisi.',
            'password'         => 'Password wajib diisi.',
            'password_confirm' => 'Konfirmasi password wajib diisi.',
        ], $_SESSION['errors']);
        $this->postCsrf('register', $this->validRegister(['name' => 'ab', 'email' => 'bukan-email']));
        $this->assertSame('Nama minimal 3 karakter.', $_SESSION['errors']['name']);
        $this->assertSame('Format email tidak valid.', $_SESSION['errors']['email']);
    }

    public function testPesanLogoutSesuaiHol(): void
    {
        $this->asCustomer()->postCsrf('logout');
        $this->assertSame('Anda berhasil logout.', $_SESSION['success'] ?? null);
    }

    public function testRoleDariFormDiabaikan(): void
    {
        $this->postCsrf('register', $this->validRegister(['role' => 'admin']));
        $this->assertSame('customer', $this->userRow('budi@example.test')['role']);
    }

    public function testEmailDinormalisasiHurufKecilDanTrim(): void
    {
        $this->postCsrf('register', $this->validRegister(['email' => '  BUDI@Example.TEST ']));
        $this->assertNotNull($this->userRow('budi@example.test'));
    }

    public function testRedirectSetelahLoginSesuaiRole(): void
    {
        $this->postCsrf('login', ['email' => 'admin@shopease.test', 'password' => 'Admin12345'])
            ->assertRedirectTo(site_url('admin'));
        $this->postCsrf('login', ['email' => 'operator@shopease.test', 'password' => 'Operator12345'])
            ->assertRedirectTo(site_url('operator'));
    }

    public function testPesanGagalGenerikUntukEmailTidakTerdaftar(): void
    {
        $this->postCsrf('login', ['email' => 'tidakada@example.test', 'password' => 'apapun123']);
        $this->assertSame('Email atau password salah.', $_SESSION['error']);
        $this->assertSame(1, $this->logCount('login_failed'));
    }

    public function testLockoutSetelahLimaGagalDanLoginBenarTetapDitolak(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'salahsalah']);
        }
        $row = $this->userRow('customer@shopease.test');
        $this->assertNotEmpty($row['locked_until']);
        $this->assertGreaterThan(time(), strtotime($row['locked_until']));
        $this->assertSame(1, $this->logCount('locked'));

        $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'Customer12345'])
            ->assertRedirectTo(site_url('login'));
        $this->assertArrayNotHasKey('isLoggedIn', $_SESSION);
        $this->assertStringContainsString('Email atau password salah.', $_SESSION['error']);
        $this->assertStringContainsString('Terlalu banyak percobaan, coba lagi beberapa menit.', $_SESSION['error']);
    }

    public function testEmailTidakTerdaftarGagalLimaKaliMendapatPesanTerkunciYangSama(): void
    {
        $terkunci = 'Email atau password salah. Terlalu banyak percobaan, coba lagi beberapa menit.';
        for ($i = 0; $i < 5; $i++) {
            $this->postCsrf('login', ['email' => 'tidakada@example.test', 'password' => 'salahsalah']);
        }
        $this->assertSame($terkunci, $_SESSION['error']);
        $this->postCsrf('login', ['email' => 'tidakada@example.test', 'password' => 'apapun12345']);
        $this->assertSame($terkunci, $_SESSION['error']);
        $this->assertSame(1, $this->logCount('locked'));
        // pesan yang sama persis dengan yang diterima email terdaftar (lihat tes lockout akun)
        $this->assertSame($terkunci, 'Email atau password salah.' . \App\Controllers\AuthController::PESAN_KUNCI);
    }

    public function testKunciCacheBerlakuPerEmailDanIp(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postCsrf('login', ['email' => 'tidakada@example.test', 'password' => 'salahsalah']);
        }
        // email lain dari IP yang sama belum terkunci: pesan biasa
        $this->postCsrf('login', ['email' => 'lain@example.test', 'password' => 'salahsalah']);
        $this->assertSame('Email atau password salah.', $_SESSION['error']);
    }

    public function testLoginBerhasilSetelahKunciKedaluwarsaDanResetPenghitung(): void
    {
        $model = new \App\Models\UserModel();
        $id    = $this->userRow('customer@shopease.test')['id_user'];
        $model->update($id, ['failed_login_attempts' => 3, 'locked_until' => date('Y-m-d H:i:s', time() - 60)]);

        $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'Customer12345']);
        $this->assertTrue($_SESSION['isLoggedIn']);
        $row = $this->userRow('customer@shopease.test');
        $this->assertSame(0, (int) $row['failed_login_attempts']);
        $this->assertNull($row['locked_until']);
    }

    public function testLogoutViaGetDitolak(): void
    {
        try {
            $status = $this->asCustomer()->get('logout')->response()->getStatusCode();
        } catch (PageNotFoundException) {
            $status = 404;
        }
        $this->assertContains($status, [404, 405]);
    }

    public function testPostTanpaCsrfDitolak(): void
    {
        unset($_COOKIE[config('Security')->cookieName]);
        $this->expectException(SecurityException::class);
        $this->post('login', ['email' => 'customer@shopease.test', 'password' => 'Customer12345']);
    }

    public function testOpenRedirectEksternalDiabaikan(): void
    {
        foreach (['https://evil.com', '//evil.com', '/\\evil.com', 'javascript:alert(1)', 'http://localhost/x'] as $jahat) {
            $_SESSION = [];
            $hasil = $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'Customer12345', 'redirect_to' => $jahat]);
            $hasil->assertRedirectTo(site_url('/'));
        }
    }

    public function testRedirectToInternalDiikuti(): void
    {
        $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'Customer12345', 'redirect_to' => '/produk/kemeja-linen-putih'])
            ->assertRedirectTo(site_url('produk/kemeja-linen-putih'));
    }

    public function testSafeRedirectHelper(): void
    {
        helper('auth');
        $this->assertSame('/katalog?q=a', safe_redirect('/katalog?q=a'));
        foreach ([null, '', 'katalog', 'https://evil.com', '//evil.com', "/a\r\nb", '/login', '/register'] as $x) {
            $this->assertNull(safe_redirect($x), (string) $x);
        }
    }

    public function testTamuDiarahkanKeLoginDariTombolKeranjang(): void
    {
        $body = html_entity_decode($this->get('produk/kemeja-linen-putih')->response()->getBody());
        $this->assertStringContainsString('redirect_to=%2Fproduk%2Fkemeja-linen-putih', $body);
    }

    public function testCustomerMelihatTooltipKeranjang(): void
    {
        $this->asCustomer()->get('produk/kemeja-linen-putih')
            ->assertSee('Keranjang tersedia di praktikum berikutnya');
    }

    public function testSesiIdleLebihDari30MenitDikeluarkan(): void
    {
        $sesi = $this->sessionFor('customer@shopease.test', ['last_activity' => time() - 1900]);
        $hasil = $this->withSession($sesi)->get('/');
        $hasil->assertRedirectTo(site_url('login'));
        $this->assertArrayNotHasKey('isLoggedIn', $_SESSION);
        $this->assertStringContainsString('Sesi berakhir', $_SESSION['error']);
    }

    public function testSesiAktifTidakDikeluarkan(): void
    {
        $this->asCustomer()->get('/')->assertStatus(200);
    }

    public function testThrottlerLoginMaksimalSepuluhPerMenit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postCsrf('login', ['email' => "x{$i}@example.test", 'password' => 'salahsalah']);
        }
        $this->assertStringNotContainsString('terlalu sering', $_SESSION['error'] ?? '');
        $this->postCsrf('login', ['email' => 'x@example.test', 'password' => 'salahsalah']);
        $this->assertStringContainsString('terlalu sering', $_SESSION['error'] ?? '');
    }

    public function testPasswordTidakMasukFlashInput(): void
    {
        $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'salahsalah']);
        $this->assertSame('customer@shopease.test', $_SESSION['_ci_old_input']['post']['email'] ?? null);
        $this->assertArrayNotHasKey('password', $_SESSION['_ci_old_input']['post'] ?? []);
    }

    public function testAuthLogsTercatatUntukSetiapEvent(): void
    {
        $this->postCsrf('register', $this->validRegister());                                                   // register
        $this->postCsrf('login', ['email' => 'budi@example.test', 'password' => 'salahsalah']);                // login_failed
        $this->postCsrf('login', ['email' => 'budi@example.test', 'password' => 'rahasia123']);                // login_success
        $budi = $this->sessionFor('budi@example.test');
        $this->withSession($budi)->postCsrf('akun/password', ['current_password' => 'rahasia123', 'new_password' => 'Baru98765x', 'new_password_confirm' => 'Baru98765x']); // password_changed
        $this->withSession($budi)->postCsrf('logout');                                                         // logout
        for ($i = 0; $i < 5; $i++) {                                                                           // locked
            $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'salahsalah']);
        }
        $op = $this->userRow('operator@shopease.test');
        $this->asAdmin()->postCsrf('admin/users/' . $op['id_user'] . '/role', ['role' => 'customer']);         // role_changed

        foreach (\App\Models\AuthLogModel::EVENTS as $e) {
            $this->assertGreaterThanOrEqual(1, $this->logCount($e), "Event {$e} tidak tercatat");
        }
    }
}
