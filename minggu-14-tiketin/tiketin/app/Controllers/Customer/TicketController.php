<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Dompdf\Dompdf;
use Dompdf\Options;

// e-ticket milik customer: daftar, tampilan kartu dengan QR, unduh PDF (FR-045 sampai FR-051)
class TicketController extends BaseController
{
    // "Tiket Saya"
    public function index()
    {
        $tiket = db_connect()->table('e_tickets e')
            ->select('e.*, t.ticket_name, ev.event_name, ev.slug, ev.event_date, ev.start_time, ev.venue, ev.poster, b.booking_code')
            ->join('booking_items i', 'i.id = e.booking_item_id')->join('ticket_categories t', 't.id = i.ticket_category_id')
            ->join('bookings b', 'b.id = i.booking_id')->join('events ev', 'ev.id = b.event_id')
            ->where('b.user_id', user_id())->orderBy('ev.event_date', 'DESC')->orderBy('e.id')->get()->getResultArray();

        return view('customer/tickets', ['tiket' => $tiket]);
    }

    // satu tiket dengan QR Code
    public function show($kode)
    {
        $tiket = $this->ambilTiket($kode);

        return view('customer/ticket', ['t' => $tiket, 'qr' => qr_gambar($tiket['qr_token'])]);
    }

    // unduh PDF tiket
    public function pdf($kode)
    {
        $tiket = $this->ambilTiket($kode);
        $html = view('customer/ticket_pdf', ['t' => $tiket, 'qr' => qr_gambar($tiket['qr_token'])]);

        $opsi = new Options();
        $opsi->set('isRemoteEnabled', false);
        $opsi->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opsi);
        $pdf->loadHtml($html);
        $pdf->setPaper([0, 0, 595.28, 290], 'portrait'); // selebar A5, setinggi kartu
        $pdf->render();
        catat_log('tiket_unduh', 'Mengunduh PDF tiket ' . $kode);

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="tiket-' . $kode . '.pdf"')
            ->setBody($pdf->output());
    }

    // tiket harus milik customer yang login, kalau bukan tampil 404
    private function ambilTiket($kode)
    {
        $tiket = db_connect()->table('e_tickets e')
            ->select('e.*, t.ticket_name, ev.event_name, ev.event_date, ev.start_time, ev.end_time, ev.venue, ev.address, b.booking_code, b.buyer_name')
            ->join('booking_items i', 'i.id = e.booking_item_id')->join('ticket_categories t', 't.id = i.ticket_category_id')
            ->join('bookings b', 'b.id = i.booking_id')->join('events ev', 'ev.id = b.event_id')
            ->where('e.ticket_code', $kode)->where('b.user_id', user_id())->get()->getRowArray();
        if ($tiket === null) {
            throw PageNotFoundException::forPageNotFound('Tiket tidak ditemukan.');
        }

        return $tiket;
    }
}
