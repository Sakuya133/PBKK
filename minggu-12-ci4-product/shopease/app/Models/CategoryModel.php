<?php

namespace App\Models;

use CodeIgniter\Model;

/** Model kategori (HOL Tahap 2). Method di bawah allowedFields adalah query pendukung. */
class CategoryModel extends Model
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id_category';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'slug', 'description'];
    protected $useTimestamps = true;

    /** Kategori beserta jumlah produk yang tampil di katalog (tersedia dan tidak di tong sampah). */
    public function withProductCount(): array
    {
        return $this->select('categories.*, COUNT(products.id_product) AS product_count')
            ->join('products', "products.id_category = categories.id_category AND products.status = 'tersedia' AND products.deleted_at IS NULL", 'left')
            ->groupBy('categories.id_category')
            ->orderBy('categories.name', 'ASC')
            ->findAll();
    }

    /** Kategori beserta jumlah seluruh produk (termasuk tidak tersedia), untuk halaman admin. */
    public function withTotalProducts(): array
    {
        return $this->select('categories.*, COUNT(products.id_product) AS product_total')
            ->join('products', 'products.id_category = categories.id_category AND products.deleted_at IS NULL', 'left')
            ->groupBy('categories.id_category')
            ->orderBy('categories.name', 'ASC')
            ->findAll();
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->first();
    }
}
