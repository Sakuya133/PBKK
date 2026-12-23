<?php

namespace App\Controllers;

use App\Models\UserModel;

// profil akun: data diri, ubah password, riwayat aktivitas (halaman Profile di PRD 9.2)
class ProfileController extends BaseController
{
    public function index()
    {
        $user = (new UserModel())->find(user_id());
        $riwayat = db_connect()->table('activity_logs')->where('user_id', user_id())->orderBy('id', 'DESC')->limit(10)->get()->getResultArray();

        return view('profile/index', ['user' => $user, 'riwayat' => $riwayat]);
    }

    // ubah nama dan telepon
    public function update()
    {
        $data  = ['name' => trim((string) $this->request->getPost('name')), 'phone' => trim((string) $this->request->getPost('phone'))];
        $aturan = ['name' => 'required|min_length[3]|max_length[100]', 'phone' => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]'];
        if (! $this->validateData($data, $aturan)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        (new UserModel())->update(user_id(), ['name' => $data['name'], 'phone' => $data['phone'] ?: null]);
        session()->set('name', $data['name']);
        catat_log('ubah_profil', 'Mengubah data profil');

        return redirect()->to(site_url('profile'))->with('success', 'Profil berhasil diperbarui.');
    }

    // ubah password: password lama harus benar
    public function password()
    {
        $user = (new UserModel())->find(user_id());
        $lama = (string) $this->request->getPost('password_lama');
        if (! password_verify($lama, $user['password'])) {
            return redirect()->to(site_url('profile'))->with('error', 'Password lama salah.');
        }
        $data = ['password' => (string) $this->request->getPost('password'), 'password_confirm' => (string) $this->request->getPost('password_confirm')];
        if (! $this->validateData($data, ['password' => 'required|min_length[8]|max_length[72]', 'password_confirm' => 'required|matches[password]'])) {
            return redirect()->to(site_url('profile'))->with('errors', $this->validator->getErrors());
        }
        (new UserModel())->update(user_id(), ['password' => password_hash($data['password'], PASSWORD_DEFAULT)]);
        catat_log('ubah_password', 'Mengubah password');

        return redirect()->to(site_url('profile'))->with('success', 'Password berhasil diubah.');
    }
}
