<?php

namespace Tests\Feature;

use Tests\Support\ShopTestCase;

/**
 * Hak akses per role. Kebijakan: admin boleh masuk /operator (pengawas),
 * operator tidak boleh masuk /admin, customer hanya /akun.
 *
 * @internal
 */
final class AccessTest extends ShopTestCase
{
    public function testCustomerKeAdminDitolakKembaliKeBeranda(): void
    {
        $this->asCustomer()->get('admin')->assertRedirectTo(site_url('/'));
        $this->assertSame('Kamu tidak punya akses ke halaman itu.', $_SESSION['error']);
    }

    public function testCustomerKeAdminUsersDanLogsDitolak(): void
    {
        $this->asCustomer()->get('admin/users')->assertRedirectTo(site_url('/'));
        $this->asCustomer()->get('admin/logs')->assertRedirectTo(site_url('/'));
    }

    public function testOperatorKeAdminDitolak(): void
    {
        $this->asOperator()->get('admin')->assertRedirectTo(site_url('/'));
    }

    public function testAdminBolehKeOperator(): void
    {
        $h = $this->asAdmin()->get('operator');
        $h->assertStatus(200);
        $h->assertSee('Dashboard operator');
    }

    public function testCustomerKeOperatorDitolak(): void
    {
        $this->asCustomer()->get('operator')->assertRedirectTo(site_url('/'));
    }

    public function testOperatorBolehKeOperator(): void
    {
        $h = $this->asOperator()->get('operator');
        $h->assertStatus(200);
        $h->assertSee('Antrean pesanan');
    }

    public function testDashboardCustomerHanyaUntukCustomer(): void
    {
        $h = $this->asCustomer()->get('akun');
        $h->assertStatus(200);
        $h->assertSee('Ringkasan akun');
        $this->asAdmin()->get('akun')->assertRedirectTo(site_url('/'));
    }

    public function testProfilDanPasswordBolehUntukSemuaRole(): void
    {
        foreach (['asCustomer', 'asOperator', 'asAdmin'] as $m) {
            $this->{$m}()->get('akun/profil')->assertStatus(200);
            $this->{$m}()->get('akun/password')->assertStatus(200);
        }
    }

    public function testAdminDashboardMenampilkanStatistik(): void
    {
        $h = $this->asAdmin()->get('admin');
        $h->assertStatus(200);
        $h->assertSee('Registrasi 7 hari terakhir');
        $h->assertSee('log terbaru');
    }

    public function testNavbarTamuDanLogin(): void
    {
        $tamu = $this->get('/');
        $tamu->assertSee('Masuk');
        $tamu->assertSee('Daftar');
        $tamu->assertDontSee('Keluar');
        $cust = $this->asCustomer()->get('/');
        $cust->assertSee('Pelanggan Contoh');
        $cust->assertSee('Keluar');
        $cust->assertSee('Ubah Password');
    }

    public function testSudahLoginTidakBisaBukaLoginDanRegister(): void
    {
        $this->asCustomer()->get('login')->assertRedirectTo(site_url('/'));
        $this->asAdmin()->get('register')->assertRedirectTo(site_url('admin'));
    }
}
