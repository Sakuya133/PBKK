<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\StockService;
use App\Models\ProductModel;
use App\Models\StockMovementModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Inventori (tugas pengembangan 3 dan tambahan A): daftar stok rendah dan habis,
 * form mutasi stok, dan riwayat mutasi per produk.
 */
class InventoryController extends BaseController
{
    private ProductModel $products;
    private StockService $stock;

    public function __construct()
    {
        $this->products = new ProductModel();
        $this->stock    = new StockService();
    }

    public function index(): string
    {
        return view('admin/inventory/index', [
            'rendah' => $this->products->lowStock(false),
            'habis'  => $this->products->lowStock(true),
            'batas'  => ProductModel::STOK_RENDAH,
        ]);
    }

    /** Form mutasi dan riwayat satu produk, dengan filter jenis dan tanggal. */
    public function show(int $id): string
    {
        $product = $this->products->adminListing()->where('products.id_product', $id)->first();
        if ($product === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }
        $type = (string) $this->request->getGet('type');
        $from = $this->tanggal((string) $this->request->getGet('from'));
        $to   = $this->tanggal((string) $this->request->getGet('to'));

        $movements = new StockMovementModel();
        $rows      = $movements->history($id, $type, $from, $to)->paginate(10, 'default', max(1, (int) $this->request->getGet('page')));
        $pager     = $movements->pager;
        $pager->only(['type', 'from', 'to']);

        return view('admin/inventory/show', [
            'product'   => $product,
            'movements' => $rows,
            'pager'     => $pager,
            'total'     => $pager->getTotal(),
            'filters'   => ['type' => $type, 'from' => (string) $from, 'to' => (string) $to],
        ]);
    }

    public function mutate(int $id): RedirectResponse
    {
        if ($this->products->find($id) === null) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }
        $type  = (string) $this->request->getPost('type');
        $aturan = [
            'type'   => 'required|in_list[in,out,adjustment]',
            'qty'    => $type === 'adjustment' ? 'required|is_natural|less_than_equal_to[2000000000]' : 'required|is_natural_no_zero|less_than_equal_to[2000000000]',
            'reason' => 'required|min_length[3]|max_length[255]',
        ];
        $pesan = [
            'type'   => ['required' => 'Jenis mutasi wajib dipilih.', 'in_list' => 'Jenis mutasi tidak valid.'],
            'qty'    => [
                'required'           => 'Jumlah wajib diisi.',
                'is_natural'         => 'Jumlah harus bilangan bulat 0 atau lebih.',
                'is_natural_no_zero' => 'Jumlah harus bilangan bulat lebih dari 0.',
                'less_than_equal_to' => 'Jumlah terlalu besar.',
            ],
            'reason' => ['required' => 'Alasan wajib diisi.', 'min_length' => 'Alasan minimal 3 karakter.', 'max_length' => 'Alasan maksimal 255 karakter.'],
        ];
        if (! $this->validate($aturan, $pesan)) {
            return redirect()->to(site_url('admin/inventory/' . $id))->withInput()->with('errors', $this->validator->getErrors());
        }

        $hasil = $this->stock->mutate($id, $type, (int) $this->request->getPost('qty'), (string) $this->request->getPost('reason'), (int) session('user_id'));
        if (! $hasil['ok']) {
            return redirect()->to(site_url('admin/inventory/' . $id))->withInput()->with('error', $hasil['message']);
        }

        return redirect()->to(site_url('admin/inventory/' . $id))
            ->with('success', 'Stok berhasil diperbarui: ' . $hasil['before'] . ' menjadi ' . $hasil['after'] . '.');
    }

    /** Tanggal YYYY-MM-DD yang valid, atau null. */
    private function tanggal(string $v): ?string
    {
        $d = \DateTime::createFromFormat('Y-m-d', $v);

        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }
}
