<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BookingModel;

// dashboard statistik (FR-061). Admin melihat semua, organizer hanya acaranya sendiri.
class DashboardController extends BaseController
{
    public function index()
    {
        (new BookingModel())->expireOld();
        $db = db_connect();

        // kartu statistik
        $q = $db->table('events')->where('deleted_at', null);
        batasi_event($q, 'id');
        $jumlahAcara = $q->countAllResults();

        $q = $db->table('ticket_categories t')->selectSum('t.sold_qty', 'n')->join('events e', 'e.id = t.event_id')->where('e.deleted_at', null);
        batasi_event($q, 'e.id');
        $terjual = (int) ($q->get()->getRowArray()['n'] ?? 0);

        $q = $db->table('bookings b')->selectSum('b.total_amount', 'n')->where('b.status', 'paid');
        batasi_event($q, 'b.event_id');
        $pendapatan = (float) ($q->get()->getRowArray()['n'] ?? 0);

        $q = $db->table('bookings b')->where('b.status', 'pending');
        batasi_event($q, 'b.event_id');
        $pending = $q->countAllResults();

        $q = $db->table('e_tickets e')->join('booking_items i', 'i.id = e.booking_item_id')->join('bookings b', 'b.id = i.booking_id')->where('e.status', 'used');
        batasi_event($q, 'b.event_id');
        $masuk = $q->countAllResults();

        $jumlahCustomer = null;
        if (peran() === 'admin') {
            $jumlahCustomer = $db->table('users u')->join('roles r', 'r.id = u.role_id')->where('r.role_name', 'customer')->where('u.deleted_at', null)->countAllResults();
        }

        // grafik 1: tiket terjual per hari, 14 hari terakhir (dari pembayaran lunas)
        $q = $db->table('payments p')->select('DATE(p.paid_at) AS hari, SUM(i.quantity) AS jumlah', false)
            ->join('bookings b', 'b.id = p.booking_id')->join('booking_items i', 'i.booking_id = b.id')
            ->where('p.payment_status', 'paid')->where('p.paid_at >=', date('Y-m-d 00:00:00', strtotime('-13 days')));
        batasi_event($q, 'b.event_id');
        $perHari = array_column($q->groupBy('DATE(p.paid_at)')->get()->getResultArray(), 'jumlah', 'hari');
        $labelHari = [];
        $dataHari = [];
        for ($i = 13; $i >= 0; $i--) {
            $tgl = date('Y-m-d', strtotime('-' . $i . ' days'));
            $labelHari[] = date('d/m', strtotime($tgl));
            $dataHari[] = (int) ($perHari[$tgl] ?? 0);
        }

        // grafik 2: pendapatan per acara (6 teratas)
        $q = $db->table('bookings b')->select('e.event_name, SUM(b.total_amount) AS total', false)->join('events e', 'e.id = b.event_id')->where('b.status', 'paid');
        batasi_event($q, 'b.event_id');
        $perAcara = $q->groupBy('e.id, e.event_name')->orderBy('total', 'DESC')->limit(6)->get()->getResultArray();

        // grafik 3: komposisi status booking
        $q = $db->table('bookings b')->select('b.status, COUNT(*) AS n');
        batasi_event($q, 'b.event_id');
        $perStatus = array_column($q->groupBy('b.status')->get()->getResultArray(), 'n', 'status');

        // daftar: booking terbaru dan tiket yang hampir habis
        $model = new BookingModel();
        $model->denganAcara();
        batasi_event($model, 'bookings.event_id');
        $terbaru = $model->orderBy('bookings.id', 'DESC')->limit(6)->find();

        $q = $db->table('ticket_categories t')->select('t.ticket_name, e.event_name, (t.quota - t.reserved_qty - t.sold_qty) AS sisa', false)
            ->join('events e', 'e.id = t.event_id')->where('e.deleted_at', null)->where('e.status', 'published')->where('t.status', 'active')
            ->where('(t.quota - t.reserved_qty - t.sold_qty) <=', 5)->where('e.event_date >=', date('Y-m-d'));
        batasi_event($q, 'e.id');
        $menipis = $q->orderBy('sisa')->limit(6)->get()->getResultArray();

        return view('admin/dashboard', [
            'jumlahAcara' => $jumlahAcara, 'terjual' => $terjual, 'pendapatan' => $pendapatan, 'pending' => $pending,
            'masuk' => $masuk, 'jumlahCustomer' => $jumlahCustomer, 'terbaru' => $terbaru, 'menipis' => $menipis,
            'grafik' => [
                'hari'   => ['label' => $labelHari, 'data' => $dataHari],
                'acara'  => ['label' => array_column($perAcara, 'event_name'), 'data' => array_map('floatval', array_column($perAcara, 'total'))],
                'status' => ['label' => array_keys($perStatus), 'data' => array_map('intval', array_values($perStatus))],
            ],
        ]);
    }
}
