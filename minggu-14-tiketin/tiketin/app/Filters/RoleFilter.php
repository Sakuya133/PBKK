<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

// filter: halaman ini hanya untuk peran tertentu, contoh pemakaian 'role:admin,organizer'
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper(['tiketin', 'url']);

        // pastikan login dulu
        $hasil = (new AuthFilter())->before($request);
        if ($hasil !== null) {
            return $hasil;
        }

        // peran tidak sesuai -> 403 akses ditolak
        if (! in_array(peran(), (array) $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody(view('errors/akses_ditolak'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
