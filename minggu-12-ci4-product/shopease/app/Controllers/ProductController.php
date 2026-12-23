<?php

namespace App\Controllers;

use App\Models\ProductImageModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class ProductController extends BaseController
{
    /** Produk tidak ada atau berstatus tidak_tersedia, atau sudah dihapus (soft delete) menghasilkan 404. */
    public function detail(string $slug): string
    {
        $model  = model(ProductModel::class);
        $produk = $model->findActiveBySlug($slug);
        if ($produk === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        return view('product/detail', [
            'product' => $produk,
            'images'  => model(ProductImageModel::class)->ordered((int) $produk['id_product']),
            'related' => $model->related((int) $produk['id_category'], (int) $produk['id_product'], 4),
        ]);
    }
}
