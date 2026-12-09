<?php

namespace App\Filters;

use App\Models\AuthLogModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Idle timeout: pengguna yang login dan tidak aktif lebih dari 30 menit
 * dikeluarkan otomatis. Dipasang global; tamu tidak terpengaruh.
 */
class SessionTimeout implements FilterInterface
{
    public const IDLE_SECONDS = 1800;

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('isLoggedIn')) {
            return;
        }

        $terakhir = (int) $session->get('last_activity');
        if ($terakhir > 0 && (time() - $terakhir) > self::IDLE_SECONDS) {
            $userId = (int) $session->get('id_user');
            $email  = (string) $session->get('email');
            $session->remove(array_keys($_SESSION ?? []));
            $session->regenerate(true);
            (new AuthLogModel())->record('logout', $userId, $email, ['reason' => 'idle_timeout']);

            return redirect()->to('/login')->with('error', 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
        }

        $session->set('last_activity', time());
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
