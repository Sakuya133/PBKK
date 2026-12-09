<?php

namespace Tests\Feature;

use App\Models\UserModel;
use Tests\Support\ShopTestCase;

/**
 * Manajemen pengguna oleh admin.
 *
 * @internal
 */
final class AdminUsersTest extends ShopTestCase
{
    public function testDaftarPenggunaTanpaKolomPassword(): void
    {
        $hasil = $this->asAdmin()->get('admin/users');
        $hasil->assertStatus(200);
        $hasil->assertSee('customer@shopease.test');
        $body = $hasil->response()->getBody();
        $this->assertStringNotContainsString('$2y$', $body);
        $this->assertStringNotContainsString('<th>Password', $body);
    }

    public function testPencarianPengguna(): void
    {
        $hasil = $this->asAdmin()->get('admin/users', ['q' => 'operator']);
        $hasil->assertSee('operator@shopease.test');
        $hasil->assertDontSee('customer@shopease.test');
    }

    public function testAdminMengubahRoleUserLainDanTercatat(): void
    {
        $target = $this->userRow('customer@shopease.test');
        $this->asAdmin()->postCsrf('admin/users/' . $target['id_user'] . '/role', ['role' => 'operator']);
        $this->assertSame('operator', $this->userRow('customer@shopease.test')['role']);

        $log = (new \App\Models\AuthLogModel())->where('event', 'role_changed')->first();
        $detail = json_decode($log['detail'], true);
        $this->assertSame('customer', $detail['from']);
        $this->assertSame('operator', $detail['to']);
        $this->assertSame((int) $this->userRow('admin@shopease.test')['id_user'], $detail['by']);
        $this->assertNotEmpty($log['created_at']);
    }

    public function testAdminTidakBisaMengubahRoleDirinyaSendiri(): void
    {
        $admin = $this->userRow('admin@shopease.test');
        $this->asAdmin()->postCsrf('admin/users/' . $admin['id_user'] . '/role', ['role' => 'customer']);
        $this->assertSame('admin', $this->userRow('admin@shopease.test')['role']);
        $this->assertSame('Kamu tidak bisa mengubah role dirimu sendiri.', $_SESSION['error']);
        $this->assertSame(0, $this->logCount('role_changed'));
    }

    public function testAdminTerakhirTidakBisaDiturunkan(): void
    {
        $model = new UserModel();
        $admin = $this->userRow('admin@shopease.test');
        $hasil = $model->changeRole(99999, (int) $admin['id_user'], 'customer');   // pelaku lain (hipotetis)
        $this->assertFalse($hasil['ok']);
        $this->assertSame('Admin terakhir tidak bisa diubah rolenya.', $hasil['message']);
        $this->assertSame('admin', $this->userRow('admin@shopease.test')['role']);
    }

    public function testAdminKeduaBisaDiturunkanOlehAdminLain(): void
    {
        $model = new UserModel();
        $cust  = $this->userRow('customer@shopease.test');
        $admin = $this->userRow('admin@shopease.test');
        $this->assertTrue($model->changeRole((int) $admin['id_user'], (int) $cust['id_user'], 'admin')['ok']);
        $this->assertTrue($model->changeRole((int) $admin['id_user'], (int) $cust['id_user'], 'customer')['ok']);
    }

    public function testRoleTidakValidDitolak(): void
    {
        $target = $this->userRow('customer@shopease.test');
        $this->asAdmin()->postCsrf('admin/users/' . $target['id_user'] . '/role', ['role' => 'superuser']);
        $this->assertSame('customer', $this->userRow('customer@shopease.test')['role']);
    }

    public function testCustomerTidakBisaMengubahRole(): void
    {
        $target = $this->userRow('operator@shopease.test');
        $this->asCustomer()->postCsrf('admin/users/' . $target['id_user'] . '/role', ['role' => 'admin'])
            ->assertRedirectTo(site_url('/'));
        $this->assertSame('operator', $this->userRow('operator@shopease.test')['role']);
    }

    public function testLogAdminDenganFilterEvent(): void
    {
        $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'salahsalah']);
        $this->postCsrf('login', ['email' => 'customer@shopease.test', 'password' => 'Customer12345']);
        $_SESSION = [];
        $hasil = $this->asAdmin()->get('admin/logs', ['event' => 'login_failed']);
        $hasil->assertStatus(200);
        $body = $hasil->response()->getBody();
        $this->assertStringContainsString('ev-login_failed', $body);
        $this->assertStringNotContainsString('ev-login_success', $body);
    }
}
