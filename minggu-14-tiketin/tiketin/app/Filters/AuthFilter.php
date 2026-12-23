<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

// filter: halaman ini hanya untuk pengguna yang sudah login
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper(['tiketin', 'url']);

        // belum login -> ke halaman login
        if (! sudah_login()) {
            $tujuan = '/' . ltrim($request->getUri()->getPath(), '/');

            return redirect()->to(site_url('login') . '?next=' . urlencode($tujuan))->with('error', 'Silakan masuk dulu.');
        }

        // akun yang dinonaktifkan atau dihapus langsung dikeluarkan
        $user = db_connect()->table('users')->select('status, deleted_at')->where('id', user_id())->get()->getRowArray();
        if ($user === null || $user['status'] !== 'active' || $user['deleted_at'] !== null) {
            session()->destroy();

            return redirect()->to(site_url('login'))->with('error', 'Akun kamu tidak aktif.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
