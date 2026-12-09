<?php

namespace App\Controllers;

use App\Models\AuthLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Registrasi, login, dan logout (HOL Authentication) beserta pengamanan tambahan:
 * pesan gagal generik, lockout per akun, dan log audit.
 */
class AuthController extends BaseController
{
    public const MAKS_GAGAL      = 5;
    public const MENIT_KUNCI     = 5;
    public const PESAN_GAGAL     = 'Email atau password salah.';

    /**
     * Hash bcrypt (cost 10) dari string acak yang tidak dipakai siapa pun.
     * Dipakai agar password_verify tetap berjalan saat email tidak terdaftar,
     * sehingga waktu respons mirip dan keberadaan akun tidak bocor lewat timing.
     */
    private const HASH_PALSU = '$2y$10$3IC0Ds/5a5qaZr38ulluMOIZ7z7k9jFjH1agj/0CYSKD/3AijlVea';

    private UserModel $users;
    private AuthLogModel $logs;

    public function __construct()
    {
        $this->users = new UserModel();
        $this->logs  = new AuthLogModel();
    }

    // ---------------------------------------------------------------- Registrasi

    public function register(): string|RedirectResponse
    {
        if (is_logged_in()) {
            return redirect()->to(role_home(session('role')));
        }

        return view('auth/register', ['errors' => session('errors') ?? []]);
    }

    public function store(): RedirectResponse
    {
        $data = [
            'name'             => trim((string) $this->request->getPost('name')),
            'email'            => strtolower(trim((string) $this->request->getPost('email'))),
            'password'         => (string) $this->request->getPost('password'),
            'password_confirm' => (string) $this->request->getPost('password_confirm'),
        ];
        $v = config('Validation');

        if (! $this->validateData($data, $v->register, $v->register_errors)) {
            flash_old_input();

            return redirect()->to(url_to('register'))->with('errors', $this->validator->getErrors());
        }

        // Role tidak pernah dibaca dari form: pendaftar publik selalu customer.
        $id = $this->users->insert([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'     => 'customer',
        ], true);
        $this->logs->record('register', (int) $id, $data['email']);

        return redirect()->to(url_to('login'))->with('success', 'Registrasi berhasil. Silakan masuk.');
    }

    // --------------------------------------------------------------------- Login

    public function login(): string|RedirectResponse
    {
        if (is_logged_in()) {
            return redirect()->to(role_home(session('role')));
        }

        return view('auth/login', [
            'errors'      => session('errors') ?? [],
            'redirect_to' => safe_redirect((string) ($this->request->getGet('redirect_to') ?? old('redirect_to'))),
        ]);
    }

    public function authenticate(): RedirectResponse
    {
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $tujuan   = safe_redirect((string) $this->request->getPost('redirect_to'));
        $balik    = url_to('login') . ($tujuan ? '?redirect_to=' . rawurlencode($tujuan) : '');
        $v        = config('Validation');

        if (! $this->validateData(['email' => $email, 'password' => $password], $v->login, $v->login_errors)) {
            flash_old_input();

            return redirect()->to($balik)->with('errors', $this->validator->getErrors());
        }

        $user = $this->users->findByEmail($email);

        // Selalu jalankan password_verify, juga untuk email yang tidak terdaftar.
        $cocok = password_verify($password, $user['password'] ?? self::HASH_PALSU);

        if ($user && $this->terkunci($user)) {
            $this->logs->record('login_failed', (int) $user['id_user'], $email, ['reason' => 'account_locked']);
            flash_old_input();

            return redirect()->to($balik)->with('error', self::PESAN_GAGAL . ' Akun dikunci sementara, coba lagi beberapa menit.');
        }

        if (! $user || ! $cocok) {
            $pesan = self::PESAN_GAGAL;
            if ($user) {
                $pesan .= $this->catatGagal($user, $email);
            } else {
                $this->logs->record('login_failed', null, $email, ['reason' => 'unknown_email']);
            }
            flash_old_input();

            return redirect()->to($balik)->with('error', $pesan);
        }

        // Berhasil: reset penghitung, ganti id sesi (cegah session fixation), simpan identitas.
        $this->users->update($user['id_user'], ['failed_login_attempts' => 0, 'locked_until' => null]);
        session()->regenerate(true);
        session()->set([
            'isLoggedIn'    => true,
            'id_user'       => (int) $user['id_user'],
            'name'          => $user['name'],
            'email'         => $user['email'],
            'role'          => $user['role'],
            'last_activity' => time(),
        ]);
        $this->logs->record('login_success', (int) $user['id_user'], $email);

        return redirect()->to($tujuan ?? role_home($user['role']))->with('success', 'Selamat datang, ' . $user['name'] . '.');
    }

    // -------------------------------------------------------------------- Logout

    public function logout(): RedirectResponse
    {
        if (is_logged_in()) {
            $this->logs->record('logout', (int) session('id_user'), (string) session('email'));
        }
        // Hapus seluruh data sesi lalu ganti id sesi.
        session()->remove(array_keys($_SESSION ?? []));
        session()->regenerate(true);

        return redirect()->to(url_to('login'))->with('success', 'Kamu sudah keluar.');
    }

    // ------------------------------------------------------------------- Pembantu

    private function terkunci(array $user): bool
    {
        return ! empty($user['locked_until']) && strtotime($user['locked_until']) > time();
    }

    /** Menambah hitungan gagal; mengunci akun pada kegagalan ke-5. Mengembalikan tambahan pesan. */
    private function catatGagal(array $user, string $email): string
    {
        $jumlah = (int) $user['failed_login_attempts'] + 1;
        $id     = (int) $user['id_user'];
        $this->logs->record('login_failed', $id, $email, ['attempt' => $jumlah]);

        if ($jumlah >= self::MAKS_GAGAL) {
            $sampai = date('Y-m-d H:i:s', time() + self::MENIT_KUNCI * 60);
            $this->users->update($id, ['failed_login_attempts' => 0, 'locked_until' => $sampai]);
            $this->logs->record('locked', $id, $email, ['locked_until' => $sampai]);

            return ' Akun dikunci sementara, coba lagi beberapa menit.';
        }
        $this->users->update($id, ['failed_login_attempts' => $jumlah]);

        return '';
    }
}
