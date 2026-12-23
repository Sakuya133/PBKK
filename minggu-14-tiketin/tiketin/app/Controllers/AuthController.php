<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

// untuk auth: register, login, logout (FR-001, FR-002, FR-003)
class AuthController extends BaseController
{
    // tampilkan halaman login
    public function login()
    {
        if (sudah_login()) {
            return redirect()->to(halaman_awal(peran()));
        }

        return view('auth/login', ['next' => $this->nextAman($this->request->getGet('next'))]);
    }

    // proses login
    public function processLogin()
    {
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $next     = $this->nextAman($this->request->getPost('next'));

        // validasi input
        if ($email === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Email dan password wajib diisi.');
        }

        // batasi percobaan gagal: 5 kali per 5 menit untuk kombinasi IP + email (anti brute force)
        $kunci  = 'gagal_login_' . md5($this->request->getIPAddress() . '|' . $email);
        $gagal  = (int) cache($kunci);
        if ($gagal >= 5) {
            catat_log('login_diblokir', 'Terlalu banyak percobaan untuk ' . $email, null);

            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan gagal. Coba lagi dalam 5 menit.');
        }

        // cari user dan cek password
        $userModel = new UserModel();
        $user      = $userModel->where('email', $email)->first();
        if ($user === null || ! password_verify($password, $user['password'])) {
            cache()->save($kunci, $gagal + 1, 300);
            catat_log('login_gagal', 'Login gagal untuk ' . $email, $user['id'] ?? null);

            // pesan sama untuk email salah dan password salah
            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }

        // akun nonaktif tidak boleh masuk (FR-007)
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun kamu dinonaktifkan. Hubungi admin.');
        }

        // login berhasil: hapus hitungan gagal dan buat sesi baru
        cache()->delete($kunci);
        $role = (new RoleModel())->find($user['role_id']);
        session()->regenerate(true);
        session()->set([
            'logged_in' => true,
            'user_id'   => (int) $user['id'],
            'name'      => $user['name'],
            'email'     => $user['email'],
            'role'      => $role['role_name'],
        ]);
        catat_log('login', 'Login berhasil sebagai ' . $role['role_name'], (int) $user['id']);

        return redirect()->to($next !== '' ? site_url(ltrim($next, '/')) : halaman_awal($role['role_name']))->with('success', 'Berhasil masuk.');
    }

    // tampilkan halaman register
    public function register()
    {
        if (sudah_login()) {
            return redirect()->to(halaman_awal(peran()));
        }

        return view('auth/register');
    }

    // proses register: akun baru selalu berperan customer
    public function processRegister()
    {
        // validasi input di server
        $aturan = [
            'name'             => 'required|min_length[3]|max_length[100]',
            'email'            => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];
        $pesan = [
            'name'             => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.'],
            'email'            => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.', 'is_unique' => 'Email sudah terdaftar.'],
            'phone'            => ['regex_match' => 'Nomor telepon hanya boleh angka, spasi, tanda + dan -, 8 sampai 20 karakter.'],
            'password'         => ['required' => 'Password wajib diisi.', 'min_length' => 'Password minimal 8 karakter.'],
            'password_confirm' => ['required' => 'Ulangi password.', 'matches' => 'Ulangi password tidak sama.'],
        ];
        $data = $this->request->getPost();
        $data['email'] = strtolower(trim((string) ($data['email'] ?? '')));
        if (! $this->validateData($data, $aturan, $pesan)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // simpan user baru dengan password ter-hash
        $role = (new RoleModel())->where('role_name', 'customer')->first();
        $id   = (new UserModel())->insert([
            'role_id'  => $role['id'],
            'name'     => trim($data['name']),
            'email'    => $data['email'],
            'phone'    => trim((string) ($data['phone'] ?? '')) ?: null,
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);
        catat_log('register', 'Akun baru: ' . $data['email'], (int) $id);

        return redirect()->to(site_url('login'))->with('success', 'Akun berhasil dibuat. Silakan masuk.');
    }

    // proses logout
    public function logout()
    {
        if (sudah_login()) {
            catat_log('logout', 'Logout');
        }
        session()->destroy();

        return redirect()->to(site_url('login'))->with('success', 'Kamu sudah keluar.');
    }

    // alamat tujuan setelah login hanya boleh alamat di situs ini (cegah open redirect)
    private function nextAman($next)
    {
        $next = (string) $next;
        if ($next === '' || $next[0] !== '/' || strpos($next, '//') === 0 || strpos($next, '\\') !== false) {
            return '';
        }

        return $next;
    }
}
