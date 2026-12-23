<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventCategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;

// kategori acara: khusus admin (tabel event_categories)
class EventCategoryController extends BaseController
{
    public function index()
    {
        $kategori = (new EventCategoryModel())
            ->select('event_categories.*, (SELECT COUNT(*) FROM events WHERE events.category_id = event_categories.id AND events.deleted_at IS NULL) AS jumlah_acara', false)
            ->orderBy('category_name')->findAll();

        return view('admin/event_categories/index', ['kategori' => $kategori]);
    }

    public function new()
    {
        return view('admin/event_categories/form', ['kategori' => null]);
    }

    // simpan kategori baru
    public function create()
    {
        $data = $this->dataForm();
        if (! $this->validateData($data, $this->aturan(null), $this->pesan())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $id = (new EventCategoryModel())->insert($data);
        catat_log('kategori_acara_tambah', 'Menambah kategori acara #' . $id . ' ' . $data['category_name']);

        return redirect()->to(site_url('admin/event-categories'))->with('success', 'Kategori acara berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $kategori = (new EventCategoryModel())->find((int) $id);
        if ($kategori === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        return view('admin/event_categories/form', ['kategori' => $kategori]);
    }

    public function update($id)
    {
        $model = new EventCategoryModel();
        if ($model->find((int) $id) === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }
        $data = $this->dataForm();
        if (! $this->validateData($data, $this->aturan((int) $id), $this->pesan())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model->update((int) $id, $data);
        catat_log('kategori_acara_ubah', 'Mengubah kategori acara #' . $id);

        return redirect()->to(site_url('admin/event-categories'))->with('success', 'Kategori acara berhasil diperbarui.');
    }

    // hapus kategori, ditolak bila masih dipakai acara
    public function delete($id)
    {
        $model = new EventCategoryModel();
        if ($model->find((int) $id) === null) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }
        $dipakai = db_connect()->table('events')->where('category_id', (int) $id)->countAllResults();
        if ($dipakai > 0) {
            return redirect()->back()->with('error', 'Kategori masih dipakai oleh acara, tidak bisa dihapus.');
        }
        $model->delete((int) $id);
        catat_log('kategori_acara_hapus', 'Menghapus kategori acara #' . $id);

        return redirect()->to(site_url('admin/event-categories'))->with('success', 'Kategori acara dihapus.');
    }

    private function dataForm()
    {
        return [
            'category_name' => trim((string) $this->request->getPost('category_name')),
            'description'   => trim((string) $this->request->getPost('description')),
        ];
    }

    private function aturan($idSendiri)
    {
        $unik = $idSendiri === null ? 'is_unique[event_categories.category_name]' : 'is_unique[event_categories.category_name,id,' . $idSendiri . ']';

        return ['category_name' => 'required|min_length[3]|max_length[80]|' . $unik, 'description' => 'permit_empty|max_length[255]'];
    }

    private function pesan()
    {
        return ['category_name' => ['required' => 'Nama kategori wajib diisi.', 'min_length' => 'Nama kategori minimal 3 karakter.', 'is_unique' => 'Nama kategori sudah ada.']];
    }
}
