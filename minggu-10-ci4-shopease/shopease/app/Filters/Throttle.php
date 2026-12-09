<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Membatasi pengiriman form: maksimal 5 permintaan per menit untuk setiap IP.
 * Memakai library Throttler bawaan CodeIgniter 4 (token bucket di cache).
 */
class Throttle implements FilterInterface
{
    public const MAKS_PER_MENIT = 5;

    public function before(RequestInterface $request, $arguments = null)
    {
        $throttler = service('throttler');
        $kunci     = 'throttle-' . md5($request->getIPAddress() . '|' . $request->getPath());

        if ($throttler->check($kunci, self::MAKS_PER_MENIT, MINUTE) === false) {
            $tunggu = max(1, $throttler->getTokenTime());

            return redirect()->back()->withInput()
                ->with('error', "Anda terlalu sering mengirim pesan. Coba lagi dalam {$tunggu} detik.");
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
