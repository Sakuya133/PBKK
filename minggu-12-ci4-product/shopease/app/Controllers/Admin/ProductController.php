<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ProductImageService;
use App\Libraries\SlugService;
use App\Libraries\StockService;
use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Manajemen produk (HOL Tahap 3). Kerangka method mengikuti HOL:
 * __construct, index, create, store, edit, update, delete, saveImages (private).
 * Method lain (dashboard, trash, restore, purge, export) adalah tambahan.
 *
 * Simpan produk, gambar, dan mutasi stok selalu dalam satu transaksi. Bila ada
 * yang gagal, database di-rollback dan berkas yang sudah terlanjur ditulis dihapus.
 */
class ProductController extends BaseController
{
    protected CategoryModel $categories;
    protected ProductModel $products;
    protected ProductImageModel $images;
    private ProductImageService $imageService;
    private StockService $stock;
    private SlugService $slugs;

    public function __construct()
    {
        $this->categories   = new CategoryModel();
        $this->products     = new ProductModel();
        $this->images       = new ProductImageModel();
        $this->imageService = new ProductImageService();
        $this->stock        = new StockService();
        $this->slugs        = new SlugService();
    }

    // ------------------------------------------------------------------
    // HOL: daftar, tambah, ubah, hapus
    // ------------------------------------------------------------------

    public function index(): string
    {
        $filters = $this->filters();
        $this->products->adminListing()->applyAdminFilters($filters)->orderBy('products.id_product', 'DESC');
        $rows  = $this->products->paginate(ProductModel::PER_HALAMAN_ADMIN, 'default', max(1, (int) $this->request->getGet('page')));
        $pager = $this->products->pager;
        $pager->only(['q', 'category', 'status', 'stok']);

        return view('admin/products/index', [
            'products'   => $rows,
            'pager'      => $pager,
            'total'      => $pager->getTotal(),
            'filters'    => $filters,
            'categories' => $this->categories->orderBy('name')->findAll(),
            'isAdmin'    => session('role') === 'admin',
            'offset'     => ($pager->getCurrentPage() - 1) * ProductModel::PER_HALAMAN_ADMIN,
        ]);
    }

    public function create(): string
    {
        return view('admin/products/create', [
            'categories' => $this->categories->orderBy('name')->findAll(),
            'maxFiles'   => ProductImageService::MAX_FILES,
        ]);
    }

    public function store(): RedirectResponse
    {
        if (! $this->validate($this->rules(), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $files = $this->imageService->sent($this->request->getFileMultiple('images'));
        $galat = $this->imageService->inspect($files);
        if ($galat !== []) {
            return redirect()->back()->withInput()->with('errors', ['images' => implode(' ', $galat)]);
        }

        $post    = $this->request->getPost();
        $stok    = (int) $post['stock'];
        $userId  = (int) session('user_id');
        $db      = db_connect();
        $written = [];

        $db->transBegin();
        try {
            $id = $this->products->insert([
                'id_category' => (int) $post['id_category'],
                'name'        => trim($post['name']),
                'slug'        => $this->slugs->unique($post['name'], 'products', 'id_product', 180),
                'description' => trim((string) ($post['description'] ?? '')),
                'price'       => $post['price'],
                'stock'       => $stok,
                'status'      => $post['status'],
            ], true);
            if (! $id) {
                throw new \RuntimeException('Produk gagal disimpan ke database.');
            }
            $this->saveImages((int) $id, $files, $written);
            $this->stock->recordInitial((int) $id, $stok, $userId);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            return $this->gagalSimpan($db, $written, $e);
        }

        return redirect()->to(site_url('admin/products'))->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $product = $this->products->find($id);
        if ($product === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        return view('admin/products/edit', [
            'product'    => $product,
            'categories' => $this->categories->orderBy('name')->findAll(),
            'images'     => $this->images->ordered($id),
            'maxFiles'   => ProductImageService::MAX_FILES,
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $product = $this->products->find($id);
        if ($product === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }
        if (! $this->validate($this->rules(), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $files = $this->imageService->sent($this->request->getFileMultiple('images'));
        $galat = $this->imageService->inspect($files, $this->images->where('id_product', $id)->countAllResults());
        if ($galat !== []) {
            return redirect()->back()->withInput()->with('errors', ['images' => implode(' ', $galat)]);
        }

        $post    = $this->request->getPost();
        $userId  = (int) session('user_id');
        $db      = db_connect();
        $written = [];

        $db->transBegin();
        try {
            $data = [
                'id_category' => (int) $post['id_category'],
                'name'        => trim($post['name']),
                'description' => trim((string) ($post['description'] ?? '')),
                'price'       => $post['price'],
                'status'      => $post['status'],
            ];
            // Slug hanya berubah bila nama berubah, supaya URL katalog lama tidak putus tanpa sebab.
            if (trim($post['name']) !== $product['name']) {
                $data['slug'] = $this->slugs->unique($post['name'], 'products', 'id_product', 180, $id);
            }
            if (! $this->products->update($id, $data)) {
                throw new \RuntimeException('Produk gagal diperbarui.');
            }

            // Stok tidak ditulis langsung: perubahannya dicatat sebagai mutasi "adjustment".
            $stokBaru = (int) $post['stock'];
            $stokLama = (int) ($db->query('SELECT stock FROM products WHERE id_product = ? FOR UPDATE', [$id])->getRowArray()['stock'] ?? -1);
            if ($stokBaru !== $stokLama) {
                $hasil = $this->stock->apply($id, 'adjustment', $stokBaru, 'Edit produk', $userId);
                if (! $hasil['ok']) {
                    throw new \RuntimeException($hasil['message']);
                }
            }

            $this->saveImages($id, $files, $written);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            return $this->gagalSimpan($db, $written, $e);
        }

        return redirect()->to(site_url('admin/products'))->with('success', 'Produk berhasil diperbarui.');
    }

    /**
     * Hapus produk. Dengan soft delete (tambahan B), produk dipindah ke tong sampah dan
     * hilang dari daftar dan katalog. Berkas gambar dihapus saat "Hapus Permanen" (purge).
     */
    public function delete(int $id): RedirectResponse
    {
        $product = $this->products->find($id);
        if ($product === null) {
            return redirect()->to(site_url('admin/products'))->with('error', 'Produk tidak ditemukan.');
        }
        $this->products->delete($id);

        return redirect()->to(site_url('admin/products'))->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * Simpan berkas gambar produk (HOL: saveImages). Berbeda dari contoh HOL, berkas yang
     * gagal tidak dilewati diam-diam: seluruh berkas sudah diperiksa lebih dulu oleh
     * ProductImageService::inspect(), dan kegagalan di sini melempar exception agar transaksi di-rollback.
     *
     * @param UploadedFile[] $files
     * @param list<string>   $written nama berkas yang sudah ditulis (untuk dibersihkan bila gagal)
     */
    private function saveImages(int $idProduct, array $files, array &$written): void
    {
        if ($files === []) {
            return;
        }
        $adaUtama = $this->images->where('id_product', $idProduct)->where('is_primary', 1)->countAllResults() > 0;
        $urut     = $this->images->nextSortOrder($idProduct);

        foreach ($files as $file) {
            $nama      = $this->imageService->store($file);
            $written[] = $nama;
            $ok = $this->images->insert([
                'id_product' => $idProduct,
                'image'      => $nama,
                // Gambar pertama produk otomatis menjadi gambar utama bila belum ada.
                'is_primary' => $adaUtama ? 0 : 1,
                'sort_order' => $urut++,
            ]);
            if (! $ok) {
                throw new \RuntimeException('Data gambar gagal disimpan.');
            }
            $adaUtama = true;
        }
    }

    // ------------------------------------------------------------------
    // Tambahan: dashboard, tong sampah, ekspor
    // ------------------------------------------------------------------

    /** Dashboard Product (tugas pengembangan 4). */
    public function dashboard(): string
    {
        $perKategori = db_connect()->table('categories')
            ->select('categories.name, COUNT(products.id_product) AS jumlah', false)
            ->join('products', 'products.id_category = categories.id_category AND products.deleted_at IS NULL', 'left')
            ->groupBy('categories.id_category')->orderBy('categories.name')->get()->getResultArray();

        return view('admin/products/dashboard', [
            'summary'       => $this->products->summary(),
            'totalKategori' => $this->categories->countAllResults(),
            'perKategori'   => $perKategori,
            'rendah'        => array_slice($this->products->lowStock(false), 0, 5),
            'habis'         => array_slice($this->products->lowStock(true), 0, 5),
            'tongSampah'    => $this->products->onlyDeleted()->countAllResults(),
        ]);
    }

    public function trash(): string
    {
        return view('admin/products/trash', ['products' => $this->products->trashed()]);
    }

    public function restore(int $id): RedirectResponse
    {
        if ($this->products->findTrashed($id) === null) {
            return redirect()->to(site_url('admin/products/trash'))->with('error', 'Produk tidak ditemukan di tong sampah.');
        }
        $this->products->restore($id);

        return redirect()->to(site_url('admin/products/trash'))->with('success', 'Produk berhasil dipulihkan.');
    }

    /** Hapus permanen: baris produk (gambar dan mutasi ikut terhapus oleh foreign key) dan berkas fisiknya. */
    public function purge(int $id): RedirectResponse
    {
        $product = $this->products->findTrashed($id);
        if ($product === null) {
            return redirect()->to(site_url('admin/products/trash'))->with('error', 'Produk tidak ditemukan di tong sampah.');
        }
        $berkas = array_column($this->images->where('id_product', $id)->findAll(), 'image');

        $db = db_connect();
        $db->transBegin();
        try {
            $this->products->delete($id, true);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Penghapusan permanen gagal.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Hapus permanen produk {id} gagal: {msg}', ['id' => $id, 'msg' => $e->getMessage()]);

            return redirect()->to(site_url('admin/products/trash'))->with('error', 'Produk tidak dapat dihapus permanen karena sudah dipakai di keranjang atau pesanan.');
        }
        foreach ($berkas as $b) {
            $this->imageService->remove($b);
        }

        return redirect()->to(site_url('admin/products/trash'))->with('success', 'Produk berhasil dihapus permanen.');
    }

    /** Ekspor CSV sesuai filter aktif, dengan proteksi CSV injection. */
    public function export(): ResponseInterface
    {
        $rows = $this->products->adminListing()->applyAdminFilters($this->filters())->orderBy('products.id_product', 'DESC')->findAll();

        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['ID', 'Nama Produk', 'Kategori', 'Harga', 'Stok', 'Status', 'Dibuat'], ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($fh, [
                $r['id_product'],
                self::csvSafe($r['name']),
                self::csvSafe($r['category_name']),
                number_format((float) $r['price'], 2, '.', ''),
                $r['stock'],
                $r['status'],
                $r['created_at'],
            ], ',', '"', '');
        }
        rewind($fh);
        $csv = "\xEF\xBB\xBF" . stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="produk-' . date('Ymd-His') . '.csv"')
            ->setBody($csv);
    }

    /** Sel yang diawali = + - @ (atau tab/CR) diberi awalan ' agar tidak dibaca sebagai rumus spreadsheet. */
    public static function csvSafe(?string $nilai): string
    {
        $nilai = (string) $nilai;
        if ($nilai !== '' && in_array($nilai[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $nilai;
        }

        return $nilai;
    }

    // ------------------------------------------------------------------
    // Pembantu
    // ------------------------------------------------------------------

    /** Filter daftar dari query string, dibatasi panjang dan nilainya. */
    private function filters(): array
    {
        return [
            'q'        => mb_substr(trim((string) $this->request->getGet('q')), 0, 60),
            'category' => max(0, (int) $this->request->getGet('category')),
            'status'   => (string) $this->request->getGet('status'),
            'stok'     => (string) $this->request->getGet('stok'),
        ];
    }

    private function gagalSimpan($db, array $written, \Throwable $e): RedirectResponse
    {
        $db->transRollback();
        foreach ($written as $nama) {
            $this->imageService->remove($nama);
        }
        log_message('error', 'Simpan produk gagal: ' . $e->getMessage());

        return redirect()->back()->withInput()->with('errors', ['form' => 'Produk gagal disimpan, tidak ada perubahan yang tersimpan. ' . $e->getMessage()]);
    }

    /** Aturan HOL ditambah is_not_unique (kategori harus ada), in_list (status), dan batas harga dan stok. */
    private function rules(): array
    {
        return [
            'id_category' => 'required|is_natural_no_zero|is_not_unique[categories.id_category]',
            'name'        => 'required|min_length[3]|max_length[150]',
            'description' => 'permit_empty|max_length[5000]',
            'price'       => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[9999999999.99]',
            'stock'       => 'required|is_natural|less_than_equal_to[2000000000]',
            'status'      => 'required|in_list[tersedia,tidak_tersedia]',
        ];
    }

    private function messages(): array
    {
        return [
            'id_category' => [
                'required'           => 'Kategori wajib dipilih.',
                'is_natural_no_zero' => 'Kategori wajib dipilih.',
                'is_not_unique'      => 'Kategori yang dipilih tidak ditemukan.',
            ],
            'name' => [
                'required'   => 'Nama produk wajib diisi.',
                'min_length' => 'Nama produk minimal 3 karakter.',
                'max_length' => 'Nama produk maksimal 150 karakter.',
            ],
            'description' => ['max_length' => 'Deskripsi maksimal 5000 karakter.'],
            'price' => [
                'required'               => 'Harga wajib diisi.',
                'decimal'                => 'Harga harus berupa angka, contoh 299000 atau 299000.50.',
                'greater_than_equal_to'  => 'Harga tidak boleh negatif.',
                'less_than_equal_to'     => 'Harga terlalu besar.',
            ],
            'stock' => [
                'required'           => 'Stok wajib diisi.',
                'is_natural'         => 'Stok harus bilangan bulat 0 atau lebih.',
                'less_than_equal_to' => 'Stok terlalu besar.',
            ],
            'status' => [
                'required' => 'Status produk wajib dipilih.',
                'in_list'  => 'Status produk tidak valid.',
            ],
        ];
    }
}
