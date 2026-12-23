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

    // ---- Pembantu unggah gambar (Minggu 12) ----

    /** @var list<string> berkas sementara yang dibuat tes */
    private array $tmpFiles = [];

    protected function tearDown(): void
    {
        service('superglobals')->setFilesArray([]);
        $_FILES = [];
        foreach ($this->tmpFiles as $f) {
            @unlink($f);
        }
        $this->tmpFiles = [];
        $this->cleanUploads();
        parent::tearDown();
    }

    /** Hapus berkas hasil unggahan tes. Berkas contoh (seed-*, thumb_seed-*) dan .htaccess dipertahankan. */
    protected function cleanUploads(): void
    {
        foreach (glob(FCPATH . 'uploads/products/*') ?: [] as $f) {
            $nama = basename($f);
            if (is_file($f) && ! str_starts_with($nama, 'seed-') && ! str_starts_with($nama, 'thumb_seed-') && $nama !== '.htaccess') {
                @unlink($f);
            }
        }
    }

    /** Nama berkas unggahan (bukan seed) yang ada di disk saat ini. */
    protected function uploadedFiles(): array
    {
        $out = [];
        foreach (glob(FCPATH . 'uploads/products/*') ?: [] as $f) {
            $nama = basename($f);
            if (is_file($f) && ! str_starts_with($nama, 'seed-') && ! str_starts_with($nama, 'thumb_seed-') && $nama !== '.htaccess') {
                $out[] = $nama;
            }
        }
        sort($out);

        return $out;
    }

    /** Buat gambar nyata dengan GD. Mengembalikan elemen $_FILES (satu berkas). */
    protected function makeImage(string $clientName = 'foto.png', string $format = 'png', int $w = 800, int $h = 600, bool $noise = false): array
    {
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, $w, $h, imagecolorallocate($im, 40, 120, 90));
        if ($noise) {
            for ($i = 0; $i < 4000; $i++) {
                imagesetpixel($im, random_int(0, $w - 1), random_int(0, $h - 1), imagecolorallocate($im, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'tst');
        match ($format) {
            'jpeg'  => imagejpeg($im, $path, 90),
            'webp'  => imagewebp($im, $path, 85),
            default => imagepng($im, $path),
        };
        $this->tmpFiles[] = $path;

        return $this->fileEntry($path, $clientName, 'image/' . $format);
    }

    /** Berkas berisi byte tertentu (untuk uji berkas palsu atau rusak). */
    protected function makeRaw(string $bytes, string $clientName, string $type = 'image/png'): array
    {
        $path = tempnam(sys_get_temp_dir(), 'tst');
        file_put_contents($path, $bytes);
        $this->tmpFiles[] = $path;

        return $this->fileEntry($path, $clientName, $type);
    }

    private function fileEntry(string $path, string $name, string $type): array
    {
        return ['name' => $name, 'type' => $type, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize($path)];
    }

    /** Pasang satu atau beberapa berkas ke $_FILES['images'] seperti kiriman peramban. */
    protected function attach(array ...$files): void
    {
        $data = ['images' => ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []]];
        foreach ($files as $f) {
            foreach ($f as $k => $v) {
                $data['images'][$k][] = $v;
            }
        }
        $_FILES = $data;
        service('superglobals')->setFilesArray($data);
    }

    /** Data form produk yang valid. */
    protected function validProduct(array $o = []): array
    {
        return array_merge([
            'id_category' => 1, 'name' => 'Kemeja Flanel Uji', 'description' => 'Kemeja untuk pengujian.',
            'price' => '189000', 'stock' => '12', 'status' => 'tersedia',
        ], $o);
    }

    protected function productRow(string $name): ?array
    {
        return (new \App\Models\ProductModel())->withDeleted()->where('name', $name)->first();
    }
}
