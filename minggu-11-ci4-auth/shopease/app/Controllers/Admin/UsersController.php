<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuthLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Manajemen pengguna oleh admin: daftar, pencarian, dan ubah role. */
class UsersController extends BaseController
{
    public function index(): string
    {
        $q     = trim((string) $this->request->getGet('q'));
        $model = (new UserModel())->listForAdmin($q);
        $page  = max(1, (int) $this->request->getGet('page'));

        return view('admin/users', [
            'users' => $model->paginate(10, 'default', $page),
            'pager' => $model->pager,
            'q'     => $q,
            'total' => $model->pager->getTotal(),
            'me'    => (int) session('id_user'),
        ]);
    }

    public function changeRole(int $id): RedirectResponse
    {
        $baru  = (string) $this->request->getPost('role');
        $model = new UserModel();
        $hasil = $model->changeRole((int) session('id_user'), $id, $baru);

        if ($hasil['ok']) {
            $target = $model->find($id);
            (new AuthLogModel())->record('role_changed', $id, $target['email'], [
                'by'   => (int) session('id_user'),
                'from' => $hasil['from'],
                'to'   => $baru,
            ]);

            return redirect()->back()->with('success', $hasil['message']);
        }

        return redirect()->back()->with('error', $hasil['message']);
    }
}
