<?php

namespace App\Controllers;

use App\Models\AuthLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Akun pengguna: ringkasan (customer), ubah profil, dan ubah password (semua role). */
class AccountController extends BaseController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    /** Dashboard customer. */
    public function index(): string
    {
        return view('account/dashboard', ['user' => $this->users->find((int) session('id_user'))]);
    }

    public function profile(): string
    {
        return view('account/profile', [
            'user'   => $this->users->find((int) session('id_user')),
            'errors' => session('errors') ?? [],
        ]);
    }

    public function updateProfile(): RedirectResponse
    {
        $data = [
            'name'    => trim((string) $this->request->getPost('name')),
            'phone'   => preg_replace('/[\s-]+/', '', trim((string) $this->request->getPost('phone'))),
            'address' => trim((string) $this->request->getPost('address')),
        ];
        $v = config('Validation');

        if (! $this->validateData($data, $v->profile, $v->profile_errors)) {
            flash_old_input();

            return redirect()->to(url_to('akun.profile'))->with('errors', $this->validator->getErrors());
        }

        $id = (int) session('id_user');
        // Hanya tiga kolom ini yang boleh diubah dari form profil (role dan email tidak).
        $this->users->update($id, [
            'name'    => $data['name'],
            'phone'   => $data['phone'] !== '' ? $data['phone'] : null,
            'address' => $data['address'] !== '' ? $data['address'] : null,
        ]);
        session()->set('name', $data['name']);

        return redirect()->to(url_to('akun.profile'))->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(): string
    {
        return view('account/password', ['errors' => session('errors') ?? []]);
    }

    public function updatePassword(): RedirectResponse
    {
        $data = [
            'current_password'     => (string) $this->request->getPost('current_password'),
            'new_password'         => (string) $this->request->getPost('new_password'),
            'new_password_confirm' => (string) $this->request->getPost('new_password_confirm'),
        ];
        $v      = config('Validation');
        $user   = $this->users->find((int) session('id_user'));
        $valid  = $this->validateData($data, $v->password_change, $v->password_change_errors);
        $errors = $valid ? [] : $this->validator->getErrors();

        if ($data['current_password'] !== '' && ! password_verify($data['current_password'], $user['password'])) {
            $errors['current_password'] = 'Password lama salah.';
        }
        if ($errors) {
            return redirect()->to(url_to('akun.password'))->with('errors', $errors);
        }

        $this->users->update($user['id_user'], ['password' => password_hash($data['new_password'], PASSWORD_DEFAULT)]);
        session()->regenerate(true);
        (new AuthLogModel())->record('password_changed', (int) $user['id_user'], $user['email']);

        return redirect()->to(url_to('akun.password'))->with('success', 'Password berhasil diubah.');
    }
}
