<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

// daftar e-ticket yang diterbitkan (FR-049)
class ETicketController extends BaseController
{
    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');

        $query = db_connect()->table('e_tickets e')->select('e.*, t.ticket_name, ev.event_name, b.booking_code')
            ->join('booking_items i', 'i.id = e.booking_item_id')->join('ticket_categories t', 't.id = i.ticket_category_id')
            ->join('bookings b', 'b.id = i.booking_id')->join('events ev', 'ev.id = b.event_id');
        batasi_event($query, 'b.event_id');
        if ($q !== '') {
            $query->groupStart()->like('e.ticket_code', $q)->orLike('e.attendee_name', $q)->orLike('b.booking_code', $q)->groupEnd();
        }
        if (in_array($status, ['valid', 'used', 'cancelled'], true)) {
            $query->where('e.status', $status);
        }
        $tiket = $query->orderBy('e.id', 'DESC')->limit(100)->get()->getResultArray();

        return view('admin/etickets/index', ['tiket' => $tiket, 'q' => $q, 'status' => $status]);
    }
}
