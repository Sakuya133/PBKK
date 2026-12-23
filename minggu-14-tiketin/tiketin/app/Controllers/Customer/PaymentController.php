<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use CodeIgniter\Exceptions\PageNotFoundException;

// pembayaran customer (FR-036 sampai FR-041)
class PaymentController extends BaseController
{
    // riwayat pembayaran milik customer
    public function index()
    {
        (new BookingModel())->expireOld();
        $pembayaran = db_connect()->table('payments p')->select('p.*, b.booking_code, e.event_name')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')
            ->where('b.user_id', user_id())->orderBy('p.id', 'DESC')->get()->getResultArray();

        return view('customer/payments', ['pembayaran' => $pembayaran]);
    }

    // pilih metode: buat atau perbarui data pembayaran pending, lalu arahkan ke gateway atau instruksi manual
    public function pay($kode)
    {
        $db = db_connect();
        (new BookingModel())->expireOld();

        $booking = $db->table('bookings')->where('booking_code', $kode)->where('user_id', user_id())->get()->getRowArray();
        if ($booking === null) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }
        if ($booking['status'] !== 'pending') {
            return redirect()->to(site_url('customer/bookings/' . $kode))->with('error', 'Booking ini tidak bisa dibayar karena statusnya ' . $booking['status'] . '.');
        }

        // metode harus salah satu yang tersedia
        $metode = (string) $this->request->getPost('payment_method');
        if (! isset(PaymentModel::METODE[$metode])) {
            return redirect()->back()->with('error', 'Pilih metode pembayaran terlebih dahulu.');
        }

        // satu booking hanya punya satu pembayaran pending, jumlahnya dari total booking (bukan dari browser)
        $ada = $db->table('payments')->where('booking_id', $booking['id'])->where('payment_status', 'pending')->get()->getRowArray();
        if ($ada === null) {
            $db->table('payments')->insert([
                'booking_id' => $booking['id'], 'payment_reference' => referensi_bayar(), 'payment_method' => $metode,
                'amount' => $booking['total_amount'], 'payment_status' => 'pending', 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $referensi = $db->table('payments')->where('id', $db->insertID())->get()->getRowArray()['payment_reference'];
        } else {
            $db->table('payments')->where('id', $ada['id'])->update(['payment_method' => $metode]);
            $referensi = $ada['payment_reference'];
        }
        catat_log('pembayaran_metode', 'Booking ' . $kode . ' memilih ' . $metode);

        // metode gateway menuju simulator, metode manual menunggu verifikasi admin
        if (in_array($metode, PaymentModel::METODE_GATEWAY, true)) {
            return redirect()->to(site_url('gateway/' . $referensi));
        }

        return redirect()->to(site_url('customer/bookings/' . $kode))->with('success', 'Konfirmasi manual dicatat. Pembayaran akan berstatus Paid setelah admin memverifikasi.');
    }
}
