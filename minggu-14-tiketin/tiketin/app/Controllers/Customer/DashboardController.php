<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;

class DashboardController extends BaseController
{
    // ringkasan akun customer
    public function index()
    {
        (new BookingModel())->expireOld();
        $db = db_connect();
        $id = user_id();

        // hitung booking per status
        $hitung = [];
        foreach ($db->table('bookings')->select('status, COUNT(*) AS n')->where('user_id', $id)->groupBy('status')->get()->getResultArray() as $r) {
            $hitung[$r['status']] = (int) $r['n'];
        }
        // tiket valid milik customer dengan acara mendatang
        $tiketAktif = $db->table('e_tickets e')->select('e.*, ev.event_name, ev.event_date, ev.start_time, ev.venue')
            ->join('booking_items i', 'i.id = e.booking_item_id')->join('bookings b', 'b.id = i.booking_id')->join('events ev', 'ev.id = b.event_id')
            ->where('b.user_id', $id)->where('e.status', 'valid')->where('ev.event_date >=', date('Y-m-d'))->orderBy('ev.event_date')->limit(5)->get()->getResultArray();
        $terbaru = (new BookingModel())->denganAcara()->where('bookings.user_id', $id)->orderBy('bookings.id', 'DESC')->limit(5)->find();

        return view('customer/dashboard', ['hitung' => $hitung, 'tiketAktif' => $tiketAktif, 'terbaru' => $terbaru]);
    }
}
