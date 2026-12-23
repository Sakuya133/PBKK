<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\SlugService;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/** CRUD kategori (HOL Tahap 3). Operator hanya boleh melihat daftar (diatur di Routes.php). */
class CategoryController extends BaseController
{
    protected CategoryModel $categories;
    private SlugService $slugs;

    public function __construct()
    {
        $this->categories = new CategoryModel();
        $this->slugs      = new SlugService();
    }

    public function index(): string
    {
        return view('admin/categories/index', [
            'categories' => $this->categories->withTotalProducts(),
            'isAdmin'    => session('role') === 'admin',
        ]);
    }

    public function create(): string
    {
        return view('admin/categories/create');
    }

    public function store(): RedirectResponse
    {
        if (! $this->validate($this->rules(), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $post = $this->request->getPost();
        $this->categories->insert([
            'name'        => trim($post['name']),
            'slug'        => $this->slugs->unique($post['name'], 'categories', 'id_category', 120),
            'description' => trim((string) ($post['description'] ?? '')),
        ]);

        return redirect()->to(site_url('admin/categories'))->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $category = $this->categories->find($id);
        if ($category === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        return view('admin/categories/edit', ['category' => $category]);
    }

    public function update(int $id): RedirectResponse
    {
        $category = $this->categories->find($id);
        if ($category === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }
        if (! $this->validate($this->rules(), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $post = $this->request->getPost();
        $data = ['name' => trim($post['name']), 'description' => trim((string) ($post['description'] ?? ''))];
        if ($data['name'] !== $category['name']) {
            $data['slug'] = $this->slugs->unique($post['name'], 'categories', 'id_category', 120, $id);
        }
        $this->categories->update($id, $data);

        return redirect()->to(site_url('admin/categories'))->with('success', 'Kategori berhasil diperbarui.');
    }

    /**
     * Kategori yang masih punya produk tidak dihapus. Produk di tong sampah ikut dihitung
     * karena foreign key fk_product_category (ON DELETE RESTRICT) juga menolaknya.
     */
    public function delete(int $id): RedirectResponse
    {
        $category = $this->categories->find($id);
        if ($category === null) {
            return redirect()->to(site_url('admin/categories'))->with('error', 'Kategori tidak ditemukan.');
        }
        $jumlah = (new ProductModel())->withDeleted()->where('id_category', $id)->countAllResults();
        if ($jumlah > 0) {
            return redirect()->to(site_url('admin/categories'))->with('error', 'Kategori masih memiliki produk.');
        }
        $this->categories->delete($id);

        return redirect()->to(site_url('admin/categories'))->with('success', 'Kategori berhasil dihapus.');
    }

    private function rules(): array
    {
        return [
            'name'        => 'required|min_length[3]|max_length[100]',
            'description' => 'permit_empty|max_length[1000]',
        ];
    }

    private function messages(): array
    {
        return [
            'name' => [
                'required'   => 'Nama kategori wajib diisi.',
                'min_length' => 'Nama kategori minimal 3 karakter.',
                'max_length' => 'Nama kategori maksimal 100 karakter.',
            ],
            'description' => ['max_length' => 'Deskripsi maksimal 1000 karakter.'],
        ];
    }
}
