<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

// kehadiran: ringkasan per acara dan riwayat check-in (FR-059, FR-060)
class AttendanceController extends BaseController
{
    public function index()
    {
        $db = db_connect();

        // ringkasan per acara: tiket terjual dan yang sudah masuk
        $ringkas = $db->table('events ev')->select("ev.id, ev.event_name, ev.event_date,
            (SELECT COUNT(*) FROM e_tickets e JOIN booking_items i ON i.id = e.booking_item_id JOIN bookings b ON b.id = i.booking_id WHERE b.event_id = ev.id AND b.status = 'paid') AS terjual,
            (SELECT COUNT(*) FROM e_tickets e JOIN booking_items i ON i.id = e.booking_item_id JOIN bookings b ON b.id = i.booking_id WHERE b.event_id = ev.id AND b.status = 'paid' AND e.status = 'used') AS masuk", false)
            ->where('ev.deleted_at', null);
        batasi_event($ringkas, 'ev.id');
        $ringkas = $ringkas->orderBy('ev.event_date', 'DESC')->get()->getResultArray();

        // riwayat check-in terbaru
        $riwayat = $db->table('check_ins c')->select('c.*, e.ticket_code, e.attendee_name, u.name AS petugas, ev.event_name')
            ->join('e_tickets e', 'e.id = c.e_ticket_id')->join('booking_items i', 'i.id = e.booking_item_id')->join('bookings b', 'b.id = i.booking_id')
            ->join('events ev', 'ev.id = b.event_id')->join('users u', 'u.id = c.officer_id');
        batasi_event($riwayat, 'b.event_id');
        $riwayat = $riwayat->orderBy('c.id', 'DESC')->limit(50)->get()->getResultArray();

        return view('admin/checkins/index', ['ringkas' => $ringkas, 'riwayat' => $riwayat]);
    }
}
