<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter autentikasi.
 *  - auth              : harus sudah login (role apa pun)
 *  - auth:admin        : harus login dan role admin
 *  - auth:operator,admin : role salah satu dari daftar
 * Belum login diarahkan ke /login (membawa redirect_to). Role tidak sesuai
 * dikembalikan ke beranda dengan pesan ramah.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn')) {
            helper(['auth', 'url']);
            $tujuan = $request->getMethod() === 'GET'
                ? '/' . ltrim($request->getUri()->getPath(), '/') . ($request->getUri()->getQuery() !== '' ? '?' . $request->getUri()->getQuery() : '')
                : null;

            return redirect()->to(login_url_for($tujuan))->with('error', 'Silakan login terlebih dahulu.');
        }

        if (! empty($arguments) && ! in_array($session->get('role'), $arguments, true)) {
            return redirect()->to('/')->with('error', 'Kamu tidak punya akses ke halaman itu.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
