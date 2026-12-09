<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Semua query produk berada di sini. Setiap method hanya mengembalikan produk
 * berstatus active, sehingga produk nonaktif tidak pernah sampai ke view.
 */
class ProductModel extends Model
{
    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'category_id', 'name', 'slug', 'description', 'price', 'stock',
        'sold_count', 'image', 'status', 'is_featured',
    ];
    protected $useTimestamps = true;

    /** Dasar query: produk aktif beserta nama dan slug kategori. */
    private function listing(): static
    {
        return $this->select('products.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = products.category_id')
            ->where('products.status', 'active');
    }

    public function featured(int $limit = 4): array
    {
        return $this->listing()->where('products.is_featured', 1)
            ->orderBy('products.sold_count', 'DESC')->findAll($limit);
    }

    public function latest(int $limit = 4): array
    {
        return $this->listing()->orderBy('products.created_at', 'DESC')->orderBy('products.id', 'DESC')->findAll($limit);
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
    public function related(int $categoryId, int $exceptId, int $limit = 4): array
    {
        return $this->listing()->where('products.category_id', $categoryId)
            ->where('products.id !=', $exceptId)->orderBy('products.sold_count', 'DESC')->findAll($limit);
    }

    public function countActive(): int
    {
        return $this->where('status', 'active')->countAllResults();
    }

    /**
     * Pencarian katalog. Dipanggil dengan paginate() oleh controller.
     * $sort: harga_asc | harga_desc | terbaru (nilai lain dianggap terbaru).
     */
    public function search(?string $q, ?string $categorySlug, string $sort): static
    {
        $this->listing();
        if ($q !== null && $q !== '') {
            $this->groupStart()
                ->like('products.name', $q)
                ->orLike('products.description', $q)
                ->groupEnd();
        }
        if ($categorySlug !== null && $categorySlug !== '') {
            $this->where('categories.slug', $categorySlug);
        }

        return match ($sort) {
            'harga_asc'  => $this->orderBy('products.price', 'ASC'),
            'harga_desc' => $this->orderBy('products.price', 'DESC'),
            default      => $this->orderBy('products.created_at', 'DESC')->orderBy('products.id', 'DESC'),
        };
    }
}
