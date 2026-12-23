<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Services;

/**
 * Pemeriksaan dan pemrosesan gambar produk.
 *
 * Pemeriksaan: jumlah, kode galat unggahan, ukuran, ekstensi asli, MIME dari ISI berkas
 * (bukan dari kiriman peramban), dan keterbacaan gambar. Satu berkas gagal membatalkan seluruh simpan.
 *
 * Pemrosesan (tambahan C): gambar dibaca ulang lalu ditulis ulang dengan GD sehingga metadata
 * EXIF (termasuk lokasi GPS) hilang, dikecilkan maksimal 1600 px, dan dibuat thumbnail 400 px
 * berawalan `thumb_`. Nama berkas acak dan ekstensinya ditentukan dari MIME.
 */
class ProductImageService
{
    public const MAX_BYTES        = 2 * 1024 * 1024;
    public const MAX_FILES        = 5;
    public const MAX_PER_PRODUCT  = 10;
    public const MAX_DIMENSION    = 1600;
    public const THUMB_SIZE       = 400;
    public const MAX_PIXELS       = 40_000_000;

    private const MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    private const CLIENT_EXT = ['jpg', 'jpeg', 'png', 'webp'];

    public function dir(): string
    {
        $dir = FCPATH . 'uploads/products/';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * Ambil berkas yang benar-benar dikirim (kolom kosong dibuang).
     *
     * @param UploadedFile[]|null $files
     *
     * @return UploadedFile[]
     */
    public function sent(?array $files): array
    {
        return array_values(array_filter($files ?? [], static fn (UploadedFile $f): bool => $f->getError() !== UPLOAD_ERR_NO_FILE));
    }

    /**
     * Periksa seluruh berkas. Mengembalikan daftar pesan galat; kosong berarti semua lolos.
     *
     * @param UploadedFile[] $files    hasil sent()
     * @param int            $existing jumlah gambar yang sudah dimiliki produk
     *
     * @return list<string>
     */
    public function inspect(array $files, int $existing = 0): array
    {
        $errors = [];
        if (count($files) > self::MAX_FILES) {
            $errors[] = 'Maksimal ' . self::MAX_FILES . ' gambar per pengiriman. Kamu memilih ' . count($files) . ' gambar.';
        }
        if ($existing + count($files) > self::MAX_PER_PRODUCT) {
            $errors[] = 'Satu produk maksimal ' . self::MAX_PER_PRODUCT . ' gambar. Produk ini sudah memiliki ' . $existing . ' gambar.';
        }

        foreach ($files as $f) {
            $nama = $f->getClientName();
            $err  = $this->inspectOne($f);
            if ($err !== null) {
                $errors[] = $nama . ': ' . $err;
            }
        }

        return $errors;
    }

    /**
     * Berkas harus benar-benar hasil unggahan HTTP (is_uploaded_file) dan tanpa kode galat.
     * Satu pengecualian: saat ENVIRONMENT === 'testing', berkas yang dibuat tes PHPUnit
     * (yang tidak melewati PHP upload handler) diterima selama kode galatnya OK dan berkasnya ada.
     * Pemeriksaan ukuran, ekstensi, dan MIME di bawahnya tetap berlaku penuh pada tes.
     */
    private function validUpload(UploadedFile $f): bool
    {
        if ($f->isValid()) {
            return true;
        }

        return ENVIRONMENT === 'testing' && $f->getError() === UPLOAD_ERR_OK && is_file($f->getRealPath());
    }

    private function inspectOne(UploadedFile $f): ?string
    {
        if (! $this->validUpload($f)) {
            return match ($f->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'ukuran melebihi batas 2 MB.',
                UPLOAD_ERR_PARTIAL                        => 'unggahan tidak lengkap, coba lagi.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'server gagal menyimpan berkas sementara.',
                default                                   => 'gagal diunggah (kode ' . $f->getError() . ').',
            };
        }
        if ($f->getSize() > self::MAX_BYTES) {
            return 'ukuran melebihi batas 2 MB.';
        }
        if (! in_array(strtolower($f->getClientExtension()), self::CLIENT_EXT, true)) {
            return 'ekstensi tidak diizinkan. Gunakan JPG, PNG, atau WEBP.';
        }
        $path = $f->getRealPath();
        $mime = $this->detectMime($path);
        if ($mime === null) {
            return 'isi berkas bukan gambar JPG, PNG, atau WEBP yang valid.';
        }
        $info = @getimagesize($path);
        if ($info === false || ! isset(self::MIME_EXT[$info['mime'] ?? ''])) {
            return 'isi berkas bukan gambar yang dapat dibaca.';
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            return 'resolusi gambar terlalu besar.';
        }

        return null;
    }

    /** MIME dibaca dari isi berkas lewat finfo. Null bila bukan JPG, PNG, atau WEBP. */
    public function detectMime(string $path): ?string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        return isset(self::MIME_EXT[$mime]) ? $mime : null;
    }

    /**
     * Proses satu berkas yang sudah lolos inspect(): simpan gambar dan thumbnail.
     * Mengembalikan nama berkas (tanpa folder).
     */
    public function store(UploadedFile $f): string
    {
        $path = $f->getRealPath();
        $mime = $this->detectMime($path) ?? throw new \RuntimeException('MIME tidak valid.');
        $name = time() . '_' . bin2hex(random_bytes(10)) . '.' . self::MIME_EXT[$mime];
        $dir  = $this->dir();

        $img = Services::image('gd')->withFile($path);
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $img->reorient();
        }
        if ($img->getWidth() > self::MAX_DIMENSION || $img->getHeight() > self::MAX_DIMENSION) {
            $img->resize(self::MAX_DIMENSION, self::MAX_DIMENSION, true, 'auto');
        }
        $img->save($dir . $name, 90);

        Services::image('gd')->withFile($dir . $name)
            ->fit(self::THUMB_SIZE, self::THUMB_SIZE, 'center')
            ->save($dir . 'thumb_' . $name, 85);

        return $name;
    }

    /** Hapus berkas gambar beserta thumbnail-nya dari disk. */
    public function remove(string $name): void
    {
        $name = basename($name);
        foreach ([$name, 'thumb_' . $name] as $f) {
            $p = $this->dir() . $f;
            if ($name !== '' && is_file($p)) {
                @unlink($p);
            }
        }
    }
}
