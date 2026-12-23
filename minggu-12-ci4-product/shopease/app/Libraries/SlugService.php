<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Pembuat slug unik. Kolom slug di HOL bertanda UNIQUE, jadi slug yang bentrok
 * diberi akhiran angka (nama, nama-2, nama-3), bukan time() seperti contoh umum,
 * supaya URL katalog publik tetap bersih dan dapat ditebak.
 */
class SlugService
{
    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    /** Slug dasar dari nama: huruf kecil, spasi menjadi tanda hubung. */
    public function base(string $name, int $max): string
    {
        helper('url');
        $slug = url_title(trim($name), '-', true);
        $slug = trim(mb_substr($slug, 0, $max), '-');

        return $slug !== '' ? $slug : 'item';
    }

    /**
     * Slug yang belum dipakai pada tabel dan kolom tertentu. Baris yang sudah di-soft delete
     * tetap dihitung karena kolom slug UNIQUE berlaku untuk semua baris.
     */
    public function unique(string $name, string $table, string $pk, int $max, ?int $exceptId = null): string
    {
        $base = $this->base($name, $max - 6);
        $slug = $base;
        $n    = 2;
        while ($this->taken($table, $pk, $slug, $exceptId)) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }

    private function taken(string $table, string $pk, string $slug, ?int $exceptId): bool
    {
        $b = $this->db->table($table)->where('slug', $slug);
        if ($exceptId !== null) {
            $b->where($pk . ' !=', $exceptId);
        }

        return $b->countAllResults() > 0;
    }
}
