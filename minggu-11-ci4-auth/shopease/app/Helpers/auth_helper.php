<?php

/**
 * Helper autentikasi: baca sesi, tujuan setelah login, dan pengaman open redirect.
 */

if (! function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return (bool) session()->get('isLoggedIn');
    }
}

if (! function_exists('current_user')) {
    /** @return array{id_user:int,name:string,email:string,role:string}|null */
    function current_user(): ?array
    {
        if (! is_logged_in()) {
            return null;
        }

        return [
            'id_user' => (int) session()->get('id_user'),
            'name'    => (string) session()->get('name'),
            'email'   => (string) session()->get('email'),
            'role'    => (string) session()->get('role'),
        ];
    }
}

if (! function_exists('role_home')) {
    /** Halaman tujuan setelah login berdasarkan role. */
    function role_home(?string $role): string
    {
        return match ($role) {
            'admin'    => '/admin',
            'operator' => '/operator',
            default    => '/',
        };
    }
}

if (! function_exists('safe_redirect')) {
    /**
     * Hanya mengizinkan path internal (diawali satu "/"). Mengembalikan null untuk
     * URL absolut, protocol-relative ("//host"), backslash, atau karakter kontrol,
     * sehingga parameter redirect_to tidak bisa dipakai untuk open redirect.
     */
    function safe_redirect(?string $path): ?string
    {
        if ($path === null || $path === '' || strlen($path) > 255) {
            return null;
        }
        if ($path[0] !== '/' || (isset($path[1]) && ($path[1] === '/' || $path[1] === '\\'))) {
            return null;
        }
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $path) === 1) {
            return null;
        }
        $bagian = parse_url($path);
        if ($bagian === false || isset($bagian['scheme']) || isset($bagian['host'])) {
            return null;
        }
        // Jangan kembali ke halaman login atau register.
        if (preg_match('#^/(login|register|logout)(/|\?|$)#', $path) === 1) {
            return null;
        }

        return $path;
    }
}

if (! function_exists('login_url_for')) {
    /** URL halaman login dengan redirect_to ke halaman saat ini (path internal). */
    function login_url_for(?string $path = null): string
    {
        $path ??= '/' . ltrim(service('request')->getUri()->getPath(), '/');
        $query = service('request')->getUri()->getQuery();
        if ($query !== '') {
            $path .= '?' . $query;
        }
        $aman = safe_redirect($path);

        return url_to('login') . ($aman ? '?redirect_to=' . rawurlencode($aman) : '');
    }
}

if (! function_exists('flash_old_input')) {
    /** Seperti withInput(), tetapi tanpa field sensitif (password) agar tidak masuk sesi. */
    function flash_old_input(array $except = ['password', 'password_confirm', 'current_password', 'new_password', 'new_password_confirm']): void
    {
        $post = array_diff_key(service('request')->getPost() ?? [], array_flip($except));
        session()->setFlashdata('_ci_old_input', ['get' => [], 'post' => $post]);
    }
}

if (! function_exists('role_label')) {
    function role_label(string $role): string
    {
        return ['admin' => 'Admin', 'operator' => 'Operator', 'customer' => 'Customer'][$role] ?? ucfirst($role);
    }
}

if (! function_exists('tgl_id')) {
    /** Tanggal berbahasa Indonesia, misalnya "9 Des 2026". */
    function tgl_id(string $datetime, bool $denganJam = false): string
    {
        $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t     = strtotime($datetime);
        $teks  = (int) date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);

        return $denganJam ? $teks . ', ' . date('H:i', $t) : $teks;
    }
}
