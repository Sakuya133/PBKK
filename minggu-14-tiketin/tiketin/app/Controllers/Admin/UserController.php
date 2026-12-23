<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

// kelola pengguna: khusus admin (FR-005, FR-007)
class UserController extends BaseController
{
    // daftar pengguna dengan pencarian dan filter
    public function index()
    {
        $q      = trim((string) $this->request->getGet('q'));
        $roleId = (int) $this->request->getGet('role');
        $status = (string) $this->request->getGet('status');

        // susun query
        $model = new UserModel();
        $model->select('users.*, roles.role_name')->join('roles', 'roles.id = users.role_id');
        if ($q !== '') {
            $model->groupStart()->like('users.name', $q)->orLike('users.email', $q)->groupEnd();
        }
        if ($roleId > 0) {
            $model->where('users.role_id', $roleId);
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $model->where('users.status', $status);
        }
        $users = $model->orderBy('users.id', 'ASC')->paginate(15);

        return view('admin/users/index', [
            'users' => $users, 'pager' => $model->pager,
            'roles' => (new RoleModel())->findAll(), 'q' => $q, 'roleId' => $roleId, 'status' => $status,
        ]);
    }

    public function new()
    {
        return view('admin/users/form', ['user' => null, 'roles' => (new RoleModel())->findAll()]);
    }

    // simpan pengguna baru
    public function create()
    {
        $data = $this->dataForm();
        if (! $this->validateData($data, $this->aturan(null), $this->pesan())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $id = (new UserModel())->insert([
            'role_id' => (int) $data['role_id'], 'name' => $data['name'], 'email' => $data['email'],
            'phone' => $data['phone'] ?: null, 'status' => $data['status'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
        catat_log('user_tambah', 'Menambah pengguna #' . $id . ' ' . $data['email']);

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $user = (new UserModel())->find((int) $id);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        return view('admin/users/form', ['user' => $user, 'roles' => (new RoleModel())->findAll()]);
    }

    // ubah pengguna
    public function update($id)
    {
        $model = new UserModel();
        $user  = $model->find((int) $id);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }
        $data = $this->dataForm();
        if (! $this->validateData($data, $this->aturan((int) $id), $this->pesan())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        // admin tidak boleh menonaktifkan atau menurunkan peran akunnya sendiri
        if ((int) $id === user_id() && ($data['status'] !== 'active' || (int) $data['role_id'] !== (int) $user['role_id'])) {
            return redirect()->back()->withInput()->with('error', 'Kamu tidak bisa menonaktifkan atau mengubah peran akunmu sendiri.');
        }
        $ubah = [
            'role_id' => (int) $data['role_id'], 'name' => $data['name'], 'email' => $data['email'],
            'phone' => $data['phone'] ?: null, 'status' => $data['status'],
        ];
        if ($data['password'] !== '') {
            $ubah['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        $model->update((int) $id, $ubah);
        catat_log('user_ubah', 'Mengubah pengguna #' . $id);

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna berhasil diperbarui.');
    }

    // aktifkan atau nonaktifkan akun
    public function toggle($id)
    {
        $model = new UserModel();
        $user  = $model->find((int) $id);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }
        if ((int) $id === user_id()) {
            return redirect()->back()->with('error', 'Kamu tidak bisa menonaktifkan akunmu sendiri.');
        }
        $baru = $user['status'] === 'active' ? 'inactive' : 'active';
        $model->update((int) $id, ['status' => $baru]);
        catat_log('user_status', 'Akun #' . $id . ' menjadi ' . $baru);

        return redirect()->back()->with('success', 'Status akun diubah menjadi ' . ($baru === 'active' ? 'aktif' : 'nonaktif') . '.');
    }

    // hapus (soft delete) pengguna
    public function delete($id)
    {
        $model = new UserModel();
        if ($model->find((int) $id) === null) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }
        if ((int) $id === user_id()) {
            return redirect()->back()->with('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        }
        $model->delete((int) $id);
        catat_log('user_hapus', 'Menghapus pengguna #' . $id);

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna dihapus.');
    }

    private function dataForm()
    {
        $post = $this->request->getPost();

        return [
            'name' => trim((string) ($post['name'] ?? '')), 'email' => strtolower(trim((string) ($post['email'] ?? ''))),
            'phone' => trim((string) ($post['phone'] ?? '')), 'role_id' => (string) ($post['role_id'] ?? ''),
            'status' => (string) ($post['status'] ?? 'active'), 'password' => (string) ($post['password'] ?? ''),
        ];
    }

    private function aturan($idSendiri)
    {
        $unik = $idSendiri === null ? 'is_unique[users.email]' : 'is_unique[users.email,id,' . $idSendiri . ']';

        return [
            'name'     => 'required|min_length[3]|max_length[100]',
            'email'    => 'required|valid_email|max_length[150]|' . $unik,
            'phone'    => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]',
            'role_id'  => 'required|is_natural_no_zero|is_not_unique[roles.id]',
            'status'   => 'required|in_list[active,inactive]',
            'password' => $idSendiri === null ? 'required|min_length[8]|max_length[72]' : 'permit_empty|min_length[8]|max_length[72]',
        ];
    }

    private function pesan()
    {
        return [
            'name'     => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.'],
            'email'    => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.', 'is_unique' => 'Email sudah dipakai.'],
            'phone'    => ['regex_match' => 'Nomor telepon tidak valid.'],
            'role_id'  => ['required' => 'Peran wajib dipilih.', 'is_not_unique' => 'Peran tidak valid.'],
            'status'   => ['in_list' => 'Status tidak valid.'],
            'password' => ['required' => 'Password wajib diisi.', 'min_length' => 'Password minimal 8 karakter.'],
        ];
    }
}
