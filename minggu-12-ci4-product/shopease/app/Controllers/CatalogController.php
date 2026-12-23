<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Katalog read-only: pencarian, filter kategori, urutan, dan pagination 8 produk. */
class CatalogController extends BaseController
{
    private const PER_HALAMAN = 8;
    private const URUTAN      = ['terbaru', 'harga_asc', 'harga_desc'];

    public function index(): string
    {
        $kategori = trim((string) $this->request->getGet('kategori'));

        return $this->tampilkan(null, $kategori, url_to('catalog'));
    }

    /** Slug kategori yang tidak ada menghasilkan 404. */
    public function category(string $slug): string
    {
        $kategori = model(CategoryModel::class)->findBySlug($slug);
        if ($kategori === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        return $this->tampilkan($kategori, $slug, url_to('category', $slug));
    }

    private function tampilkan(?array $kategoriAktif, string $slugKategori, string $actionUrl): string
    {
        $q    = mb_substr(trim((string) $this->request->getGet('q')), 0, 60);
        $sort = (string) $this->request->getGet('sort');
        $sort = in_array($sort, self::URUTAN, true) ? $sort : 'terbaru';

        $model  = model(ProductModel::class);
        $halaman = max(1, (int) $this->request->getGet('page'));
        $produk  = $model->search($q, $slugKategori, $sort)->paginate(self::PER_HALAMAN, 'default', $halaman);
        $pager  = $model->pager;
        $pager->only(['q', 'kategori', 'sort']);

        return view('catalog/index', [
            'products'     => $produk,
            'pager'        => $pager,
            'total'        => $pager->getTotal(),
            'q'            => $q,
            'sort'         => $sort,
            'slugKategori' => $slugKategori,
            'activeCat'    => $kategoriAktif,
            'categories'   => model(CategoryModel::class)->orderBy('name')->findAll(),
            'actionUrl'    => $actionUrl,
        ]);
    }
}
