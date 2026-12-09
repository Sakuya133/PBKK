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
}
