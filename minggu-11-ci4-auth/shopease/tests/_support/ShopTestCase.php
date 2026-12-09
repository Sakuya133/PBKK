<?php

namespace Tests\Support;

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Dasar semua tes ShopEase: database test terpisah (db_shopease_test),
 * dimigrasi dan di-seed ulang untuk setiap tes.
 */
abstract class ShopTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace   = 'App';
    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $seed        = DatabaseSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        cache()->clean();                                   // View Cell memakai cache
        \Config\Services::resetSingle('throttler');          // bucket throttler tidak boleh terbawa antar tes
    }

    /**
     * Pada FeatureTestTrait, PageNotFoundException muncul sebagai exception
     * (halaman 404 dirender oleh exception handler). Helper ini menerima keduanya.
     */
    protected function assertNotFound(string $uri, array $query = []): void
    {
        try {
            $status = $this->get($uri, $query)->response()->getStatusCode();
        } catch (PageNotFoundException) {
            $status = 404;
        }
        $this->assertSame(404, $status, "URI {$uri} seharusnya 404");
    }

    /** Token CSRF valid: cookie dan field form memakai hash yang sama. */
    protected function csrfFields(): array
    {
        $security = service('security');
        $_COOKIE[config('Security')->cookieName] = $security->getHash();

        return [$security->getTokenName() => $security->getHash()];
    }

    /** Data form kontak yang valid. */
    protected function validContact(array $override = []): array
    {
        return array_merge([
            'nama'   => 'Ida Bagus Gde Dimas',
            'email'  => 'dimas@example.test',
            'subjek' => 'Tanya stok produk',
            'pesan'  => 'Apakah Earbuds Nirkabel Aero tersedia dalam warna hitam?',
        ], $override);
    }

    // ---- Pembantu autentikasi (Minggu 11) ----

    /** Sesi login untuk akun seeder dengan email tertentu. */
    protected function sessionFor(string $email, array $extra = []): array
    {
        $u = (new \App\Models\UserModel())->findByEmail($email);

        return array_merge([
            'isLoggedIn'    => true,
            'user_id'       => (int) $u['id_user'],
            'name'          => $u['name'],
            'email'         => $u['email'],
            'role'          => $u['role'],
            'last_activity' => time(),
        ], $extra);
    }

    protected function asAdmin(): static
    {
        return $this->withSession($this->sessionFor('admin@shopease.test'));
    }

    protected function asOperator(): static
    {
        return $this->withSession($this->sessionFor('operator@shopease.test'));
    }

    protected function asCustomer(): static
    {
        return $this->withSession($this->sessionFor('customer@shopease.test'));
    }

    protected function userRow(string $email): ?array
    {
        return (new \App\Models\UserModel())->findByEmail($email);
    }

    protected function logCount(string $event): int
    {
        return (new \App\Models\AuthLogModel())->where('event', $event)->countAllResults();
    }

    /** POST dengan token CSRF valid. */
    protected function postCsrf(string $uri, array $data = [])
    {
        return $this->post($uri, array_merge($this->csrfFields(), $data));
    }

    protected function validRegister(array $override = []): array
    {
        return array_merge([
            'name'             => 'Budi Santoso',
            'email'            => 'budi@example.test',
            'password'         => 'rahasia123',
            'password_confirm' => 'rahasia123',
        ], $override);
    }
}
