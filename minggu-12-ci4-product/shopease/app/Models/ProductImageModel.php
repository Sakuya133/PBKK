<?php

namespace App\Models;

use CodeIgniter\Model;

/** Model gambar produk (HOL Tahap 2). `sort_order` dan `created_at` adalah tambahan. */
class ProductImageModel extends Model
{
    protected $table         = 'product_images';
    protected $primaryKey    = 'id_image';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_product', 'image', 'is_primary', 'sort_order'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /** Galeri satu produk: gambar utama dulu, lalu menurut urutan. */
    public function forProduct(int $idProduct): array
    {
        return $this->where('id_product', $idProduct)
            ->orderBy('is_primary', 'DESC')->orderBy('sort_order', 'ASC')->orderBy('id_image', 'ASC')->findAll();
    }

    /** Galeri menurut urutan tampil (utama tidak dipaksa di depan), dipakai halaman kelola galeri. */
    public function ordered(int $idProduct): array
    {
        return $this->where('id_product', $idProduct)->orderBy('sort_order', 'ASC')->orderBy('id_image', 'ASC')->findAll();
    }

    public function nextSortOrder(int $idProduct): int
    {
        $row = $this->selectMax('sort_order', 'maks')->where('id_product', $idProduct)->first();

        return (int) ($row['maks'] ?? -1) + 1;
    }
}
