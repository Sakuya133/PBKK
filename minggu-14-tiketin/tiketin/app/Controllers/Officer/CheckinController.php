<?php

namespace App\Controllers\Officer;

use App\Controllers\BaseController;

// check-in tiket oleh petugas (FR-052 sampai FR-060). Keputusan valid atau tidak selalu dari server.
class CheckinController extends BaseController
{
    // halaman pemindai: pilih acara, scan kamera, atau input manual
    public function index()
    {
        $db = db_connect();
        $boleh = event_boleh_diakses(); // null = semua acara (admin)

        $query = $db->table('events')->select('id, event_name, event_date, venue')->where('deleted_at', null)->where('status !=', 'draft')->orderBy('event_date', 'ASC');
        if ($boleh !== null) {
            $query->whereIn('id', $boleh ?: [0]);
        }
        $acara = $query->get()->getResultArray();

        // acara terpilih: dari query string, kalau tidak ada pakai acara pertama
        $idPilih = (int) $this->request->getGet('event');
        $terpilih = null;
        foreach ($acara as $a) {
            if ((int) $a['id'] === $idPilih || ($terpilih === null && $idPilih === 0)) {
                $terpilih = $a;
            }
        }
        $ringkas = $terpilih ? $this->ringkasan((int) $terpilih['id']) : null;
        $terakhir = $terpilih ? $this->riwayat((int) $terpilih['id']) : [];

        return view('officer/checkin', ['acara' => $acara, 'terpilih' => $terpilih, 'ringkas' => $ringkas, 'terakhir' => $terakhir]);
    }

    // proses satu kode (token QR atau kode tiket). Mengembalikan JSON.
    public function scan()
    {
        $db = db_connect();
        $idEvent = (int) $this->request->getPost('event_id');
        $kode = trim((string) $this->request->getPost('code'));

        // petugas hanya boleh memproses acara yang ditugaskan kepadanya
        $boleh = event_boleh_diakses();
        if ($boleh !== null && ! in_array($idEvent, $boleh, true)) {
            return $this->balas('merah', 'Tidak diizinkan', 'Kamu tidak ditugaskan di acara ini.', null, $idEvent, 403);
        }
        if ($kode === '' || strlen($kode) > 64) {
            return $this->balas('merah', 'Kode kosong', 'Masukkan atau pindai kode tiket.', null, $idEvent);
        }

        // cari tiket: 32 karakter heksadesimal = token QR, selain itu dianggap kode tiket
        $query = $db->table('e_tickets e')
            ->select('e.*, t.ticket_name, i.booking_id, b.status AS booking_status, b.event_id, ev.event_name')
            ->join('booking_items i', 'i.id = e.booking_item_id')->join('ticket_categories t', 't.id = i.ticket_category_id')
            ->join('bookings b', 'b.id = i.booking_id')->join('events ev', 'ev.id = b.event_id');
        if (preg_match('/^[0-9a-fA-F]{32}$/', $kode) === 1) {
            $query->where('e.qr_token', strtolower($kode));
        } else {
            $query->where('e.ticket_code', strtoupper($kode));
        }
        $tiket = $query->get()->getRowArray();

        // tiket tidak ada
        if ($tiket === null) {
            catat_log('checkin_ditolak', 'Kode tidak dikenal pada acara #' . $idEvent);

            return $this->balas('merah', 'Tiket tidak valid', 'Kode tidak ditemukan di sistem.', null, $idEvent);
        }
        $info = ['kode' => $tiket['ticket_code'], 'nama' => $tiket['attendee_name'], 'kategori' => $tiket['ticket_name'], 'acara' => $tiket['event_name']];

        // tiket untuk acara lain
        if ((int) $tiket['event_id'] !== $idEvent) {
            $this->catatTolak($tiket, 'Tiket untuk acara lain');

            return $this->balas('merah', 'Acara tidak sesuai', 'Tiket ini untuk acara "' . $tiket['event_name'] . '".', $info, $idEvent);
        }
        // booking harus lunas
        if ($tiket['booking_status'] !== 'paid') {
            $this->catatTolak($tiket, 'Booking berstatus ' . $tiket['booking_status']);

            return $this->balas('merah', 'Tiket tidak berlaku', 'Booking berstatus ' . $tiket['booking_status'] . '.', $info, $idEvent);
        }
        if ($tiket['status'] === 'cancelled') {
            $this->catatTolak($tiket, 'Tiket dibatalkan');

            return $this->balas('merah', 'Tiket dibatalkan', 'Tiket ini sudah tidak berlaku.', $info, $idEvent);
        }

        // check-in atomik: hanya satu permintaan yang berhasil mengubah valid menjadi used
        $db->query("UPDATE e_tickets SET status = 'used' WHERE id = ? AND status = 'valid'", [(int) $tiket['id']]);
        if ($db->affectedRows() === 1) {
            $db->table('check_ins')->insert(['e_ticket_id' => (int) $tiket['id'], 'officer_id' => user_id(), 'checkin_time' => date('Y-m-d H:i:s'), 'status' => 'success', 'note' => null]);
            catat_log('checkin_berhasil', 'Check-in ' . $tiket['ticket_code'] . ' acara #' . $idEvent);

            return $this->balas('hijau', 'Check-in berhasil', 'Silakan masuk.', $info, $idEvent);
        }

        // gagal berarti tiket sudah dipakai (oleh permintaan lain)
        $pertama = $db->table('check_ins')->where('e_ticket_id', (int) $tiket['id'])->where('status', 'success')->orderBy('id')->get()->getRowArray();
        $this->catatTolak($tiket, 'Tiket sudah dipakai');
        $kapan = $pertama ? tgl_jam($pertama['checkin_time']) : 'sebelumnya';

        return $this->balas('kuning', 'Tiket sudah dipakai', 'Tiket ini sudah check-in pada ' . $kapan . '.', $info, $idEvent);
    }

    // ---------- bagian pembantu ----------

    private function catatTolak($tiket, $alasan)
    {
        db_connect()->table('check_ins')->insert(['e_ticket_id' => (int) $tiket['id'], 'officer_id' => user_id(), 'checkin_time' => date('Y-m-d H:i:s'), 'status' => 'rejected', 'note' => $alasan]);
        catat_log('checkin_ditolak', $alasan . ': ' . $tiket['ticket_code']);
    }

    // balasan JSON; csrf baru disertakan karena token berganti setiap permintaan
    private function balas($warna, $judul, $pesan, $info, $idEvent, $kode = 200)
    {
        return $this->response->setStatusCode($kode)->setJSON([
            'warna' => $warna, 'judul' => $judul, 'pesan' => $pesan, 'tiket' => $info,
            'ringkas' => $idEvent > 0 ? $this->ringkasan($idEvent) : null, 'csrf' => csrf_hash(),
        ]);
    }

    // jumlah tiket terjual dan yang sudah masuk
    private function ringkasan($idEvent)
    {
        $db = db_connect();
        $dasar = $db->table('e_tickets e')->join('booking_items i', 'i.id = e.booking_item_id')->join('bookings b', 'b.id = i.booking_id')
            ->where('b.event_id', $idEvent)->where('b.status', 'paid');
        $total = (clone $dasar)->countAllResults();
        $masuk = (clone $dasar)->where('e.status', 'used')->countAllResults();

        return ['total' => $total, 'masuk' => $masuk];
    }

    private function riwayat($idEvent)
    {
        return db_connect()->table('check_ins c')->select('c.*, e.ticket_code, e.attendee_name, u.name AS petugas')
            ->join('e_tickets e', 'e.id = c.e_ticket_id')->join('booking_items i', 'i.id = e.booking_item_id')->join('bookings b', 'b.id = i.booking_id')
            ->join('users u', 'u.id = c.officer_id')->where('b.event_id', $idEvent)->orderBy('c.id', 'DESC')->limit(8)->get()->getResultArray();
    }
}
