<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Membatasi pengiriman form per IP per menit (token bucket di cache).
 * Tanpa argumen maksimal 5; "throttle:10" memakai batas 10.
 * Field password tidak ikut disimpan ke sesi saat redirect.
 */
class Throttle implements FilterInterface
{
    public const MAKS_PER_MENIT = 5;

    public function before(RequestInterface $request, $arguments = null)
    {
        $maks      = isset($arguments[0]) ? max(1, (int) $arguments[0]) : self::MAKS_PER_MENIT;
        $throttler = service('throttler');
        $kunci     = 'throttle-' . md5($request->getIPAddress() . '|' . $request->getPath());

        if ($throttler->check($kunci, $maks, MINUTE) === false) {
            $tunggu = max(1, $throttler->getTokenTime());
            helper('auth');
            flash_old_input();

            return redirect()->back()
                ->with('error', "Anda terlalu sering mengirim permintaan. Coba lagi dalam {$tunggu} detik.");
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
