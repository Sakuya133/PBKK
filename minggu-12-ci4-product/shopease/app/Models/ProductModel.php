<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model produk (HOL Tahap 2) dengan soft delete (pengembangan tambahan B).
 * Method di bawah allowedFields dipakai katalog publik (hanya produk tersedia
 * yang tidak berada di tong sampah) dan halaman admin.
 */
class ProductModel extends Model
{
    protected $table         = 'products';
    protected $primaryKey    = 'id_product';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_category', 'name', 'slug', 'description', 'price', 'stock', 'status'];
    protected $useTimestamps = true;

    // Tambahan: produk yang dihapus disimpan di tong sampah (kolom deleted_at).
    protected $useSoftDeletes = true;
    protected $deletedField   = 'deleted_at';

    public const PER_HALAMAN_ADMIN = 10;
    public const STOK_RENDAH       = 5;

    // ------------------------------------------------------------------
    // Katalog publik
    // ------------------------------------------------------------------

    /** Dasar query katalog: produk tersedia beserta kategori dan gambar utama. */
    private function listing(): static
    {
        return $this->select('products.*, categories.name AS category_name, categories.slug AS category_slug, '
                . '(SELECT pi.image FROM product_images pi WHERE pi.id_product = products.id_product '
                . 'ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id_image ASC LIMIT 1) AS primary_image', false)
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.status', 'tersedia');
    }

    public function featured(int $limit = 4): array
    {
        return $this->listing()->where('products.is_featured', 1)
            ->orderBy('products.sold_count', 'DESC')->findAll($limit);
    }

    public function latest(int $limit = 4): array
    {
        return $this->listing()->orderBy('products.created_at', 'DESC')->orderBy('products.id_product', 'DESC')->findAll($limit);
    }

    public function bestSellers(int $limit = 4): array
    {
        return $this->listing()->orderBy('products.sold_count', 'DESC')->findAll($limit);
    }

    public function findActiveBySlug(string $slug): ?array
    {
        return $this->listing()->where('products.slug', $slug)->first();
    }

    /** Produk lain di kategori yang sama. */
    public function related(int $idCategory, int $exceptId, int $limit = 4): array
    {
        return $this->listing()->where('products.id_category', $idCategory)
            ->where('products.id_product !=', $exceptId)->orderBy('products.sold_count', 'DESC')->findAll($limit);
    }

    public function countActive(): int
    {
        return $this->where('status', 'tersedia')->countAllResults();
    }

    /**
     * Pencarian katalog publik. Dipanggil dengan paginate() oleh controller.
     * $sort: harga_asc | harga_desc | terbaru (nilai lain dianggap terbaru).
     */
    public function search(?string $q, ?string $categorySlug, string $sort): static
    {
        $this->listing();
        if ($q !== null && $q !== '') {
            $q = self::escapeLike($q);
            $this->groupStart()
                ->like('products.name', $q, 'both', true)
                ->orLike('products.description', $q, 'both', true)
                ->groupEnd();
        }
        if ($categorySlug !== null && $categorySlug !== '') {
            $this->where('categories.slug', $categorySlug);
        }

        return match ($sort) {
            'harga_asc'  => $this->orderBy('products.price', 'ASC'),
            'harga_desc' => $this->orderBy('products.price', 'DESC'),
            default      => $this->orderBy('products.created_at', 'DESC')->orderBy('products.id_product', 'DESC'),
        };
    }

    // ------------------------------------------------------------------
    // Halaman admin
    // ------------------------------------------------------------------

    /** Dasar daftar admin: semua produk (tidak di tong sampah) beserta nama kategori dan gambar utama. */
    public function adminListing(): static
    {
        return $this->select('products.*, categories.name AS category_name, '
                . '(SELECT pi.image FROM product_images pi WHERE pi.id_product = products.id_product '
                . 'ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id_image ASC LIMIT 1) AS primary_image', false)
            ->join('categories', 'categories.id_category = products.id_category');
    }

    /**
     * Terapkan filter pencarian admin. Query Builder CI 4.7 hanya menambahkan `ESCAPE '!'`
     * pada LIKE dan tidak meng-escape `%` atau `_` di dalam kata kunci, jadi escape dilakukan
     * lebih dulu oleh escapeLike(): kata kunci "%" dicari sebagai tanda persen, bukan "semua".
     *
     * @param array{q?:string,category?:int,status?:string,stok?:string} $f
     */
    public function applyAdminFilters(array $f): static
    {
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $this->like('products.name', self::escapeLike($q), 'both', true);
        }
        if (! empty($f['category'])) {
            $this->where('products.id_category', (int) $f['category']);
        }
        if (in_array($f['status'] ?? '', ['tersedia', 'tidak_tersedia'], true)) {
            $this->where('products.status', $f['status']);
        }
        $stok = $f['stok'] ?? '';
        if ($stok === 'habis') {
            $this->where('products.stock', 0);
        } elseif ($stok === 'rendah') {
            $this->where('products.stock >', 0)->where('products.stock <=', self::STOK_RENDAH);
        }

        return $this;
    }

    /** Escape `!`, `%`, dan `_` dengan karakter escape `!` agar menjadi teks biasa pada LIKE ... ESCAPE '!'. */
    public static function escapeLike(string $q): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
    }

    /** Ringkasan untuk Dashboard Product (tugas pengembangan 4). */
    public function summary(): array
    {
        $row = $this->select('COUNT(*) AS total, '
            . "SUM(status = 'tersedia') AS tersedia, SUM(status = 'tidak_tersedia') AS tidak_tersedia, "
            . 'SUM(stock = 0) AS habis, SUM(stock > 0 AND stock <= ' . self::STOK_RENDAH . ') AS rendah, '
            . 'COALESCE(SUM(price * stock), 0) AS nilai_stok', false)->first();

        return [
            'total'          => (int) $row['total'],
            'tersedia'       => (int) $row['tersedia'],
            'tidak_tersedia' => (int) $row['tidak_tersedia'],
            'habis'          => (int) $row['habis'],
            'rendah'         => (int) $row['rendah'],
            'nilai_stok'     => (float) $row['nilai_stok'],
        ];
    }

    /** Daftar produk dengan stok rendah (1 sampai batas) atau habis (0). */
    public function lowStock(bool $habis): array
    {
        $this->adminListing();
        if ($habis) {
            $this->where('products.stock', 0);
        } else {
            $this->where('products.stock >', 0)->where('products.stock <=', self::STOK_RENDAH);
        }

        return $this->orderBy('products.stock', 'ASC')->orderBy('products.name', 'ASC')->findAll();
    }

    // ------------------------------------------------------------------
    // Tong sampah (soft delete)
    // ------------------------------------------------------------------

    public function trashed(): array
    {
        return $this->onlyDeleted()
            ->select('products.*, categories.name AS category_name', false)
            ->join('categories', 'categories.id_category = products.id_category')
            ->orderBy('products.deleted_at', 'DESC')->findAll();
    }

    public function findTrashed(int $id): ?array
    {
        return $this->onlyDeleted()->where('products.id_product', $id)->first();
    }

    public function restore(int $id): bool
    {
        return $this->db->table($this->table)->where('id_product', $id)->where('deleted_at IS NOT NULL', null, false)
            ->update(['deleted_at' => null, 'updated_at' => date('Y-m-d H:i:s')]);
    }
}
