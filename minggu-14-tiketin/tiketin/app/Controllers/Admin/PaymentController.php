<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\PaymentModel;

// daftar pembayaran, verifikasi manual, dan log callback gateway (FR-042 sampai FR-044)
class PaymentController extends BaseController
{
    public function index()
    {
        (new BookingModel())->expireOld();
        $status = (string) $this->request->getGet('status');

        $query = db_connect()->table('payments p')->select('p.*, b.booking_code, b.buyer_name, b.event_id, e.event_name')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id');
        batasi_event($query, 'b.event_id');
        if (in_array($status, ['pending', 'paid', 'failed', 'expired', 'refunded'], true)) {
            $query->where('p.payment_status', $status);
        }
        $pembayaran = $query->orderBy('p.id', 'DESC')->limit(60)->get()->getResultArray();

        // log callback hanya untuk admin
        $log = [];
        if (peran() === 'admin') {
            $log = db_connect()->table('payment_logs l')->select('l.*, p.payment_reference')->join('payments p', 'p.id = l.payment_id', 'left')->orderBy('l.id', 'DESC')->limit(15)->get()->getResultArray();
        }

        return view('admin/payments/index', ['pembayaran' => $pembayaran, 'status' => $status, 'log' => $log]);
    }

    // verifikasi manual: pembayaran konfirmasi manual dijadikan lunas oleh admin
    public function verify($id)
    {
        $pembayaran = db_connect()->table('payments')->where('id', (int) $id)->get()->getRowArray();
        if ($pembayaran === null) {
            return redirect()->back()->with('error', 'Pembayaran tidak ditemukan.');
        }
        if ($pembayaran['payment_method'] !== 'manual') {
            return redirect()->back()->with('error', 'Hanya pembayaran konfirmasi manual yang diverifikasi admin. Metode lain lewat gateway.');
        }
        [$ok, $pesan] = (new PaymentModel())->bayarLunas($pembayaran['id']);
        if ($ok) {
            catat_log('pembayaran_verifikasi', 'Verifikasi manual ' . $pembayaran['payment_reference']);
        }

        return redirect()->back()->with($ok ? 'success' : 'error', $pesan);
    }
}
