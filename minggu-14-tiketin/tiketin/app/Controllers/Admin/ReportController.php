<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// laporan (FR-062 sampai FR-068): tampil di web, unduh PDF atau Excel
class ReportController extends BaseController
{
    // jenis laporan yang tersedia
    private const JENIS = [
        'acara'      => 'Daftar Acara',
        'penjualan'  => 'Penjualan Tiket',
        'transaksi'  => 'Transaksi Pembayaran',
        'pendapatan' => 'Pendapatan per Acara',
        'kategori'   => 'Penjualan per Kategori Tiket',
        'peserta'    => 'Daftar Peserta',
        'kehadiran'  => 'Kehadiran Peserta',
    ];

    public function index()
    {
        $filter = $this->bacaFilter();
        $laporan = $this->susun($filter);

        $q = db_connect()->table('events')->select('id, event_name')->where('deleted_at', null)->orderBy('event_name');
        batasi_event($q, 'id');

        return view('admin/reports/index', ['jenis' => self::JENIS, 'filter' => $filter, 'laporan' => $laporan, 'daftarEvent' => $q->get()->getResultArray()]);
    }

    // unduh PDF atau Excel
    public function download($format)
    {
        $filter = $this->bacaFilter();
        $laporan = $this->susun($filter);
        $nama = 'laporan-' . $filter['jenis'] . '-' . date('Ymd-His');

        if ($format === 'pdf') {
            $html = view('admin/reports/pdf', ['laporan' => $laporan, 'filter' => $filter]);
            $opsi = new Options();
            $opsi->set('defaultFont', 'DejaVu Sans');
            $opsi->set('isRemoteEnabled', false);
            $pdf = new Dompdf($opsi);
            $pdf->loadHtml($html);
            $pdf->setPaper('A4', count($laporan['kolom']) > 6 ? 'landscape' : 'portrait');
            $pdf->render();
            catat_log('laporan_pdf', 'Mencetak ' . $laporan['judul']);

            return $this->response->setHeader('Content-Type', 'application/pdf')->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '.pdf"')->setBody($pdf->output());
        }

        // Excel
        $buku = new Spreadsheet();
        $sheet = $buku->getActiveSheet();
        $sheet->setTitle(mb_substr($laporan['judul'], 0, 30));
        $sheet->setCellValue('A1', $laporan['judul']);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'Dicetak ' . tgl_jam(date('Y-m-d H:i:s')) . ' WIB');

        // baris judul kolom
        foreach ($laporan['kolom'] as $i => $kolom) {
            $sel = $sheet->getCell([$i + 1, 4]);
            $sel->setValueExplicit($kolom, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }
        $akhir = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($laporan['kolom']));
        $sheet->getStyle('A4:' . $akhir . '4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A4:' . $akhir . '4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('7A1F2B');

        // isi: nilai selalu ditulis sebagai teks atau angka, tidak pernah sebagai rumus
        foreach ($laporan['baris'] as $r => $baris) {
            foreach (array_values($baris) as $c => $nilai) {
                $sel = $sheet->getCell([$c + 1, $r + 5]);
                if (is_int($nilai) || is_float($nilai)) {
                    $sel->setValueExplicit($nilai, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                } else {
                    $teks = (string) $nilai;
                    // cegah formula injection: sel yang diawali = + - @ diberi tanda kutip di depan
                    if ($teks !== '' && strpos('=+-@', $teks[0]) !== false) {
                        $teks = "'" . $teks;
                    }
                    $sel->setValueExplicit($teks, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
        }
        for ($c = 1; $c <= count($laporan['kolom']); $c++) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
        ob_start();
        (new Xlsx($buku))->save('php://output');
        $isi = ob_get_clean();
        catat_log('laporan_excel', 'Mengekspor ' . $laporan['judul']);

        return $this->response->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '.xlsx"')->setBody($isi);
    }

    // ---------- bagian pembantu ----------

    private function bacaFilter()
    {
        $jenis = (string) $this->request->getGet('jenis');
        $dari = (string) $this->request->getGet('dari');
        $sampai = (string) $this->request->getGet('sampai');

        return [
            'jenis'  => isset(self::JENIS[$jenis]) ? $jenis : 'penjualan',
            'event'  => (int) $this->request->getGet('event'),
            'dari'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) === 1 ? $dari : '',
            'sampai' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) === 1 ? $sampai : '',
        ];
    }

    // kumpulkan judul, nama kolom, dan baris data untuk satu jenis laporan
    private function susun($f)
    {
        $db = db_connect();
        $judul = self::JENIS[$f['jenis']];
        $baris = [];

        if ($f['jenis'] === 'acara') {
            $kolom = ['Acara', 'Kategori', 'Organizer', 'Tanggal', 'Lokasi', 'Status', 'Kuota', 'Terjual'];
            $q = $db->table('events e')->select('e.event_name, c.category_name, u.name AS organizer, e.event_date, e.venue, e.status,
                (SELECT COALESCE(SUM(quota),0) FROM ticket_categories t WHERE t.event_id = e.id) AS kuota,
                (SELECT COALESCE(SUM(sold_qty),0) FROM ticket_categories t WHERE t.event_id = e.id) AS terjual', false)
                ->join('event_categories c', 'c.id = e.category_id')->join('users u', 'u.id = e.organizer_id')->where('e.deleted_at', null);
            batasi_event($q, 'e.id');
            $this->saring($q, 'e.id', 'e.event_date', $f);
            foreach ($q->orderBy('e.event_date')->get()->getResultArray() as $r) {
                $baris[] = [$r['event_name'], $r['category_name'], $r['organizer'], tgl_id($r['event_date'], false), $r['venue'], $r['status'], (int) $r['kuota'], (int) $r['terjual']];
            }
        } elseif ($f['jenis'] === 'penjualan') {
            $kolom = ['Kode Booking', 'Acara', 'Kategori Tiket', 'Jumlah', 'Harga Satuan', 'Subtotal', 'Tanggal Bayar'];
            $q = $db->table('booking_items i')->select('b.booking_code, e.event_name, t.ticket_name, i.quantity, i.unit_price, i.subtotal, p.paid_at')
                ->join('bookings b', 'b.id = i.booking_id')->join('events e', 'e.id = b.event_id')->join('ticket_categories t', 't.id = i.ticket_category_id')
                ->join('payments p', "p.booking_id = b.id AND p.payment_status = 'paid'")->where('b.status', 'paid');
            batasi_event($q, 'b.event_id');
            $this->saring($q, 'b.event_id', 'p.paid_at', $f, true);
            foreach ($q->orderBy('p.paid_at', 'DESC')->get()->getResultArray() as $r) {
                $baris[] = [$r['booking_code'], $r['event_name'], $r['ticket_name'], (int) $r['quantity'], (float) $r['unit_price'], (float) $r['subtotal'], tgl_jam($r['paid_at'])];
            }
        } elseif ($f['jenis'] === 'transaksi') {
            $kolom = ['Referensi', 'Kode Booking', 'Acara', 'Metode', 'Jumlah', 'Status', 'Dibayar'];
            $q = $db->table('payments p')->select('p.payment_reference, b.booking_code, e.event_name, p.payment_method, p.amount, p.payment_status, p.paid_at, p.created_at')
                ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id');
            batasi_event($q, 'b.event_id');
            $this->saring($q, 'b.event_id', 'p.created_at', $f, true);
            foreach ($q->orderBy('p.id', 'DESC')->get()->getResultArray() as $r) {
                $baris[] = [$r['payment_reference'], $r['booking_code'], $r['event_name'], \App\Models\PaymentModel::METODE[$r['payment_method']] ?? $r['payment_method'], (float) $r['amount'], $r['payment_status'], $r['paid_at'] ? tgl_jam($r['paid_at']) : '-'];
            }
        } elseif ($f['jenis'] === 'pendapatan') {
            $kolom = ['Acara', 'Jumlah Booking Lunas', 'Tiket Terjual', 'Pendapatan Tiket', 'Biaya Admin', 'Total Diterima'];
            // ambil booking lunas (sudah difilter), jumlahkan per acara
            $q = $db->table('bookings b')->select('b.id, e.id AS event_id, e.event_name, b.subtotal, b.admin_fee, b.total_amount, (SELECT COALESCE(SUM(quantity),0) FROM booking_items WHERE booking_id = b.id) AS jml_tiket', false)
                ->join('events e', 'e.id = b.event_id')->where('b.status', 'paid');
            batasi_event($q, 'b.event_id');
            $this->saring($q, 'b.event_id', 'b.booking_date', $f, true);
            $per = [];
            foreach ($q->get()->getResultArray() as $r) {
                $id = $r['event_id'];
                $per[$id] = $per[$id] ?? ['nama' => $r['event_name'], 'booking' => 0, 'tiket' => 0, 'subtotal' => 0.0, 'biaya' => 0.0, 'total' => 0.0];
                $per[$id]['booking']++;
                $per[$id]['tiket'] += (int) $r['jml_tiket'];
                $per[$id]['subtotal'] += (float) $r['subtotal'];
                $per[$id]['biaya'] += (float) $r['admin_fee'];
                $per[$id]['total'] += (float) $r['total_amount'];
            }
            usort($per, static fn ($x, $y) => $y['total'] <=> $x['total']);
            foreach ($per as $r) {
                $baris[] = [$r['nama'], $r['booking'], $r['tiket'], $r['subtotal'], $r['biaya'], $r['total']];
            }
        } elseif ($f['jenis'] === 'kategori') {
            $kolom = ['Acara', 'Kategori Tiket', 'Harga', 'Kuota', 'Terjual', 'Reserved', 'Sisa', 'Pendapatan'];
            $q = $db->table('ticket_categories t')->select('e.event_name, t.ticket_name, t.price, t.quota, t.sold_qty, t.reserved_qty')->join('events e', 'e.id = t.event_id')->where('e.deleted_at', null);
            batasi_event($q, 'e.id');
            $this->saring($q, 'e.id', 'e.event_date', $f);
            foreach ($q->orderBy('e.event_name')->orderBy('t.price')->get()->getResultArray() as $r) {
                $baris[] = [$r['event_name'], $r['ticket_name'], (float) $r['price'], (int) $r['quota'], (int) $r['sold_qty'], (int) $r['reserved_qty'], (int) $r['quota'] - (int) $r['sold_qty'] - (int) $r['reserved_qty'], (float) $r['price'] * (int) $r['sold_qty']];
            }
        } elseif ($f['jenis'] === 'peserta') {
            $kolom = ['Kode Tiket', 'Nama Peserta', 'Email', 'Acara', 'Kategori', 'Kode Booking', 'Status'];
            $q = $db->table('e_tickets e')->select('e.ticket_code, e.attendee_name, e.attendee_email, ev.event_name, t.ticket_name, b.booking_code, e.status')
                ->join('booking_items i', 'i.id = e.booking_item_id')->join('ticket_categories t', 't.id = i.ticket_category_id')->join('bookings b', 'b.id = i.booking_id')->join('events ev', 'ev.id = b.event_id');
            batasi_event($q, 'b.event_id');
            $this->saring($q, 'b.event_id', 'e.issued_at', $f, true);
            foreach ($q->orderBy('ev.event_name')->orderBy('e.attendee_name')->get()->getResultArray() as $r) {
                $baris[] = [$r['ticket_code'], $r['attendee_name'], $r['attendee_email'], $r['event_name'], $r['ticket_name'], $r['booking_code'], $r['status']];
            }
        } else { // kehadiran
            $kolom = ['Kode Tiket', 'Nama Peserta', 'Acara', 'Kategori', 'Waktu Check-in', 'Petugas'];
            $q = $db->table('check_ins c')->select('e.ticket_code, e.attendee_name, ev.event_name, t.ticket_name, c.checkin_time, u.name AS petugas')
                ->join('e_tickets e', 'e.id = c.e_ticket_id')->join('booking_items i', 'i.id = e.booking_item_id')->join('ticket_categories t', 't.id = i.ticket_category_id')
                ->join('bookings b', 'b.id = i.booking_id')->join('events ev', 'ev.id = b.event_id')->join('users u', 'u.id = c.officer_id')->where('c.status', 'success');
            batasi_event($q, 'b.event_id');
            $this->saring($q, 'b.event_id', 'c.checkin_time', $f, true);
            foreach ($q->orderBy('c.checkin_time', 'DESC')->get()->getResultArray() as $r) {
                $baris[] = [$r['ticket_code'], $r['attendee_name'], $r['event_name'], $r['ticket_name'], tgl_jam($r['checkin_time']), $r['petugas']];
            }
        }

        return ['judul' => $judul, 'kolom' => $kolom, 'baris' => $baris];
    }

    // terapkan filter acara dan rentang tanggal. $pakaiWaktu = kolom bertipe datetime.
    private function saring($q, $kolomEvent, $kolomTanggal, $f, $pakaiWaktu = false)
    {
        if ($f['event'] > 0) {
            $q->where($kolomEvent, $f['event']);
        }
        if ($f['dari'] !== '') {
            $q->where($kolomTanggal . ' >=', $f['dari'] . ($pakaiWaktu ? ' 00:00:00' : ''));
        }
        if ($f['sampai'] !== '') {
            $q->where($kolomTanggal . ' <=', $f['sampai'] . ($pakaiWaktu ? ' 23:59:59' : ''));
        }
    }
}
