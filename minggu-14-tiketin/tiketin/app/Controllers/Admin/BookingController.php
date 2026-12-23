<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use CodeIgniter\Exceptions\PageNotFoundException;

// kelola booking di panel pengelola (FR-033, FR-034). Organizer hanya melihat booking acaranya.
class BookingController extends BaseController
{
    public function index()
    {
        (new BookingModel())->expireOld();
        $q      = trim((string) $this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');
        $event  = (int) $this->request->getGet('event');

        // susun query
        $model = new BookingModel();
        $model->denganAcara();
        batasi_event($model, 'bookings.event_id');
        if ($q !== '') {
            $model->groupStart()->like('bookings.booking_code', $q)->orLike('bookings.buyer_name', $q)->orLike('bookings.buyer_email', $q)->groupEnd();
        }
        if (in_array($status, ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $model->where('bookings.status', $status);
        }
        if ($event > 0) {
            $model->where('bookings.event_id', $event);
        }
        $booking = $model->orderBy('bookings.id', 'DESC')->paginate(12);

        return view('admin/bookings/index', ['booking' => $booking, 'pager' => $model->pager, 'q' => $q, 'status' => $status, 'event' => $event, 'daftarEvent' => $this->daftarEvent()]);
    }

    public function show($kode)
    {
        (new BookingModel())->expireOld();
        $booking = $this->ambilBooking($kode);
        $db = db_connect();

        $items = $db->table('booking_items i')->select('i.*, t.ticket_name')->join('ticket_categories t', 't.id = i.ticket_category_id')->where('i.booking_id', $booking['id'])->get()->getResultArray();
        $pembayaran = $db->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getResultArray();
        $tiket = $db->table('e_tickets e')->select('e.*, t.ticket_name')->join('booking_items i', 'i.id = e.booking_item_id')->join('ticket_categories t', 't.id = i.ticket_category_id')
            ->where('i.booking_id', $booking['id'])->orderBy('e.id')->get()->getResultArray();

        return view('admin/bookings/show', ['booking' => $booking, 'items' => $items, 'pembayaran' => $pembayaran, 'tiket' => $tiket]);
    }

    // refund manual: khusus admin
    public function refund($kode)
    {
        $booking = $this->ambilBooking($kode);
        [$ok, $pesan] = (new BookingModel())->refund($booking['id']);
        if ($ok) {
            catat_log('booking_refund', 'Refund booking ' . $kode);
        }

        return redirect()->to(site_url('admin/bookings/' . $kode))->with($ok ? 'success' : 'error', $pesan);
    }

    // booking harus milik acara yang boleh diakses (organizer lain mendapat 404)
    private function ambilBooking($kode)
    {
        $model = new BookingModel();
        $model->denganAcara();
        batasi_event($model, 'bookings.event_id');
        $booking = $model->where('bookings.booking_code', $kode)->first();
        if ($booking === null) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        return $booking;
    }

    private function daftarEvent()
    {
        $q = db_connect()->table('events')->select('id, event_name')->where('deleted_at', null)->orderBy('event_name');
        batasi_event($q, 'id');

        return $q->get()->getResultArray();
    }
}
