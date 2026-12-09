<?php

namespace App\Controllers;

use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class ProductController extends BaseController
{
    /** Produk tidak ada atau berstatus inactive menghasilkan 404. */
    public function detail(string $slug): string
    {
        $model  = model(ProductModel::class);
        $produk = $model->findActiveBySlug($slug);
        if ($produk === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        return view('product/detail', [
            'product' => $produk,
            'related' => $model->related((int) $produk['category_id'], (int) $produk['id'], 4),
        ]);
    }
}
