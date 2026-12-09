<?php

namespace Tests\Feature;

use Tests\Support\ShopTestCase;

/**
 * Ubah profil dan ubah password.
 *
 * @internal
 */
final class AccountTest extends ShopTestCase
{
    public function testProfilDiperbarui(): void
    {
        $this->asCustomer()->postCsrf('akun/profil', ['name' => 'Nama Baru', 'phone' => '0812-3456-7890', 'address' => 'Jl. Baru 5'])
            ->assertRedirectTo(site_url('akun/profil'));
        $row = $this->userRow('customer@shopease.test');
        $this->assertSame('Nama Baru', $row['name']);
        $this->assertSame('081234567890', $row['phone']);
    }

    public function testTeleponTidakValidDitolak(): void
    {
        foreach (['12345', '08123', 'abcdefghij', '+1555123456'] as $telp) {
            $this->asCustomer()->postCsrf('akun/profil', ['name' => 'Nama Baru', 'phone' => $telp, 'address' => ''])
                ->assertRedirectTo(site_url('akun/profil'));
            $this->assertArrayHasKey('phone', $_SESSION['errors'] ?? [], $telp);
        }
    }

    public function testProfilTidakBisaMengubahRoleAtauEmail(): void
    {
        $this->asCustomer()->postCsrf('akun/profil', ['name' => 'Nama Baru', 'role' => 'admin', 'email' => 'hack@example.test']);
        $row = $this->userRow('customer@shopease.test');
        $this->assertSame('customer', $row['role']);
        $this->assertSame('customer@shopease.test', $row['email']);
    }

    private function ubah(array $o = []): void
    {
        $this->asCustomer()->postCsrf('akun/password', array_merge([
            'current_password' => 'Customer12345', 'new_password' => 'Baru98765x', 'new_password_confirm' => 'Baru98765x',
        ], $o));
    }

    public function testPasswordLamaSalahDitolak(): void
    {
        $this->ubah(['current_password' => 'salahsalah']);
        $this->assertSame('Password lama salah.', $_SESSION['errors']['current_password'] ?? null);
        $this->assertTrue(password_verify('Customer12345', $this->userRow('customer@shopease.test')['password']));
    }

    public function testPasswordBaruTidakBolehSamaDenganLama(): void
    {
        $this->ubah(['new_password' => 'Customer12345', 'new_password_confirm' => 'Customer12345']);
        $this->assertArrayHasKey('new_password', $_SESSION['errors'] ?? []);
    }

    /** @dataProvider passwordLemah */
    public function testPasswordBaruLemahDitolak(string $baru): void
    {
        $this->ubah(['new_password' => $baru, 'new_password_confirm' => $baru]);
        $this->assertArrayHasKey('new_password', $_SESSION['errors'] ?? [], $baru);
    }

    public static function passwordLemah(): iterable
    {
        yield 'pendek'           => ['Ab1'];
        yield 'hanya huruf'      => ['hurufsajaaa'];
        yield 'hanya angka'      => ['12345678901'];
        yield 'umum password123' => ['password123'];
        yield 'umum kapital'     => ['Qwerty123'];
        yield 'umum admin123'    => ['admin123'];
    }

    public function testKonfirmasiPasswordBaruHarusSama(): void
    {
        $this->ubah(['new_password_confirm' => 'Lain98765x']);
        $this->assertArrayHasKey('new_password_confirm', $_SESSION['errors'] ?? []);
    }

    public function testGantiPasswordBerhasil(): void
    {
        $this->ubah();
        $this->assertSame('Password berhasil diubah.', $_SESSION['success']);
        $this->assertTrue(password_verify('Baru98765x', $this->userRow('customer@shopease.test')['password']));
        $this->assertTrue($_SESSION['isLoggedIn']);                 // tetap login, id sesi diganti
        $this->assertSame(1, $this->logCount('password_changed'));
    }
}
