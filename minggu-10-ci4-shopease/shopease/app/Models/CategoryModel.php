<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'slug', 'description', 'icon'];
    protected $useTimestamps = true;

    /** Semua kategori beserta jumlah produk aktif, urut nama. */
    public function withProductCount(): array
    {
        return $this->select('categories.*, COUNT(products.id) AS product_count')
            ->join('products', "products.category_id = categories.id AND products.status = 'active'", 'left')
            ->groupBy('categories.id')
            ->orderBy('categories.name', 'ASC')
            ->findAll();
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->first();
    }
}
