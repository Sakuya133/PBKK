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
    public const PESAN_KUNCI     = ' Terlalu banyak percobaan, coba lagi beberapa menit.';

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
            'phone'            => preg_replace('/[\s-]+/', '', trim((string) $this->request->getPost('phone'))),   // tambahan
            'address'          => trim((string) $this->request->getPost('address')),                              // tambahan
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
            'phone'    => $data['phone'] !== '' ? $data['phone'] : null,
            'address'  => $data['address'] !== '' ? $data['address'] : null,
        ], true);
        $this->logs->record('register', (int) $id, $data['email']);

        return redirect()->to(url_to('login'))->with('success', 'Registrasi berhasil. Silakan login.');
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

        // Kunci per kombinasi email + IP (cache) berlaku untuk email terdaftar maupun tidak,
        // sehingga pesan terkunci tidak membocorkan apakah email ada. Kunci per akun (DB)
        // tetap dipakai untuk akun yang ada.
        if ($this->terkunciCache($email) || ($user && $this->terkunci($user))) {
            $this->logs->record('login_failed', $user ? (int) $user['id_user'] : null, $email, ['reason' => 'locked']);
            flash_old_input();

            return redirect()->to($balik)->with('error', self::PESAN_GAGAL . self::PESAN_KUNCI);
        }

        if (! $user || ! $cocok) {
            $pesan = self::PESAN_GAGAL . $this->catatGagal($user, $email);
            flash_old_input();

            return redirect()->to($balik)->with('error', $pesan);
        }

        // Berhasil: reset penghitung, ganti id sesi (cegah session fixation), simpan identitas.
        $this->users->update($user['id_user'], ['failed_login_attempts' => 0, 'locked_until' => null]);
        cache()->delete($this->kunciCache('gagal', $email));
        session()->regenerate(true);
        session()->set([
            'isLoggedIn'    => true,
            'user_id'       => (int) $user['id_user'],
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
        // Catat dulu, baru hancurkan session.
        if (is_logged_in()) {
            $this->logs->record('logout', (int) session('user_id'), (string) session('email'));
        }
        session()->remove(array_keys($_SESSION ?? []));   // juga efektif di lingkungan testing, tempat destroy() tidak berbuat apa-apa
        session()->destroy();
        if (ENVIRONMENT !== 'testing') {
            session()->start();   // sesi baru yang bersih, supaya pesan flash di bawah tidak hilang (di testing destroy() tidak aktif)
        }

        return redirect()->to(url_to('login'))->with('success', 'Anda berhasil logout.');
    }

    // ------------------------------------------------------------------- Pembantu

    private function terkunci(array $user): bool
    {
        return ! empty($user['locked_until']) && strtotime($user['locked_until']) > time();
    }

    private function kunciCache(string $jenis, string $email): string
    {
        return 'login_' . $jenis . '_' . md5($email . '|' . $this->request->getIPAddress());
    }

    private function terkunciCache(string $email): bool
    {
        return cache()->get($this->kunciCache('kunci', $email)) !== null;
    }

    /**
     * Mencatat kegagalan. Hitungan per email + IP disimpan di cache (juga untuk email tidak
     * terdaftar). Pada kegagalan ke-5 kunci cache dipasang selama MENIT_KUNCI menit, dan untuk
     * akun yang ada, kunci DB (locked_until) ikut dipasang. Mengembalikan tambahan pesan.
     */
    private function catatGagal(?array $user, string $email): string
    {
        $ttl    = self::MENIT_KUNCI * 60;
        $kunci  = $this->kunciCache('gagal', $email);
        $jumlah = (int) cache()->get($kunci) + 1;
        $id     = $user ? (int) $user['id_user'] : null;
        $this->logs->record('login_failed', $id, $email, $user ? ['attempt' => $jumlah] : ['reason' => 'unknown_email', 'attempt' => $jumlah]);

        $dbJumlah = $user ? (int) $user['failed_login_attempts'] + 1 : 0;
        if ($jumlah >= self::MAKS_GAGAL || $dbJumlah >= self::MAKS_GAGAL) {
            $sampai = date('Y-m-d H:i:s', time() + $ttl);
            cache()->save($this->kunciCache('kunci', $email), 1, $ttl);
            cache()->delete($kunci);
            if ($user) {
                $this->users->update($id, ['failed_login_attempts' => 0, 'locked_until' => $sampai]);
            }
            $this->logs->record('locked', $id, $email, ['locked_until' => $sampai]);

            return self::PESAN_KUNCI;
        }
        cache()->save($kunci, $jumlah, $ttl);
        if ($user) {
            $this->users->update($id, ['failed_login_attempts' => $dbJumlah]);
        }

        return '';
    }
}
