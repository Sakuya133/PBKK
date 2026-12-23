<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\EventModel;
use CodeIgniter\Exceptions\PageNotFoundException;

// pemesanan tiket oleh customer (FR-026 sampai FR-035)
class BookingController extends BaseController
{
    // halaman checkout: ringkasan pesanan, data pembeli, nama peserta
    public function checkout($slug)
    {
        $event = $this->ambilEventTerbuka($slug);
        $pilihan = $this->bacaPilihan($this->request->getGet('qty'));
        if (! $pilihan) {
            return redirect()->to(site_url('events/' . $slug))->with('error', 'Pilih minimal satu tiket.');
        }

        // hitung ringkasan dari harga di database (bukan dari browser)
        [$baris, $galat] = $this->hitungBaris($event, $pilihan);
        if ($galat) {
            return redirect()->to(site_url('events/' . $slug))->with('error', implode(' ', $galat));
        }
        $subtotal = array_sum(array_column($baris, 'subtotal'));
        $biayaAdmin = (int) config('Tiketin')->adminFee;

        $user = db_connect()->table('users')->where('id', user_id())->get()->getRowArray();

        return view('customer/checkout', [
            'event' => $event, 'baris' => $baris, 'subtotal' => $subtotal, 'biayaAdmin' => $biayaAdmin,
            'diskon' => 0, 'total' => $subtotal + $biayaAdmin, 'user' => $user,
            'batasMenit' => (int) config('Tiketin')->paymentTimeLimit,
        ]);
    }

    // buat booking. Stok dikunci dan dipotong dalam satu transaksi.
    public function store()
    {
        $db = db_connect();
        $slug = (string) $this->request->getPost('event_slug');

        // booking kedaluwarsa dibersihkan dulu supaya stoknya ikut terhitung
        (new BookingModel())->expireOld();

        $event = $this->ambilEventTerbuka($slug);
        $pilihan = $this->bacaPilihan($this->request->getPost('qty'));
        if (! $pilihan) {
            return redirect()->to(site_url('events/' . $slug))->with('error', 'Pilih minimal satu tiket.');
        }

        // validasi data pembeli
        $pembeli = [
            'buyer_name'  => trim((string) $this->request->getPost('buyer_name')),
            'buyer_email' => strtolower(trim((string) $this->request->getPost('buyer_email'))),
            'buyer_phone' => trim((string) $this->request->getPost('buyer_phone')),
        ];
        $aturan = [
            'buyer_name'  => 'required|min_length[3]|max_length[100]',
            'buyer_email' => 'required|valid_email|max_length[150]',
            'buyer_phone' => 'required|regex_match[/^[0-9+\- ]{8,20}$/]',
        ];
        $pesan = [
            'buyer_name'  => ['required' => 'Nama pembeli wajib diisi.', 'min_length' => 'Nama pembeli minimal 3 karakter.'],
            'buyer_email' => ['required' => 'Email pembeli wajib diisi.', 'valid_email' => 'Format email tidak valid.'],
            'buyer_phone' => ['required' => 'Nomor telepon wajib diisi.', 'regex_match' => 'Nomor telepon tidak valid.'],
        ];
        $galat = [];
        if (! $this->validateData($pembeli, $aturan, $pesan)) {
            $galat = $this->validator->getErrors();
        }

        // nama peserta: satu nama per tiket
        $peserta = [];
        $semuaNama = (array) $this->request->getPost('attendees');
        foreach ($pilihan as $idTiket => $jumlah) {
            $daftar = array_values((array) ($semuaNama[$idTiket] ?? []));
            for ($i = 0; $i < $jumlah; $i++) {
                $nama = trim((string) ($daftar[$i] ?? ''));
                if ($nama === '' || mb_strlen($nama) > 100) {
                    $galat['peserta'] = 'Nama setiap peserta wajib diisi (maksimal 100 karakter).';
                    $nama = '';
                }
                $peserta[$idTiket][] = $nama;
            }
        }
        if ($galat) {
            return redirect()->back()->withInput()->with('errors', $galat);
        }

        // mulai transaksi
        $db->transBegin();
        $subtotal = 0;
        $baris = [];
        $ids = array_keys($pilihan);
        sort($ids);
        foreach ($ids as $idTiket) {
            $jumlah = $pilihan[$idTiket];

            // kunci baris supaya dua orang tidak rebutan tiket terakhir
            $tiket = $db->query('SELECT * FROM ticket_categories WHERE id = ? AND event_id = ? FOR UPDATE', [$idTiket, (int) $event['id']])->getRowArray();
            if ($tiket === null) {
                $db->transRollback();

                return redirect()->to(site_url('events/' . $slug))->with('error', 'Kategori tiket tidak ditemukan.');
            }
            // cek tiket sedang dijual (habis dibedakan dari tidak dijual)
            $statusJual = status_penjualan($tiket);
            if ($statusJual === 'habis') {
                $db->transRollback();

                return redirect()->to(site_url('events/' . $slug))->with('error', 'Tiket ' . $tiket['ticket_name'] . ' sudah habis.');
            }
            if ($statusJual !== 'dijual') {
                $db->transRollback();

                return redirect()->to(site_url('events/' . $slug))->with('error', 'Tiket ' . $tiket['ticket_name'] . ' sedang tidak dijual.');
            }
            // cek batas per pesanan
            if ($jumlah > (int) $tiket['max_per_order']) {
                $db->transRollback();

                return redirect()->to(site_url('events/' . $slug))->with('error', 'Maksimal ' . $tiket['max_per_order'] . ' tiket ' . $tiket['ticket_name'] . ' per pesanan.');
            }
            // cek stok cukup
            $sisa = stok_tersedia($tiket);
            if ($sisa < $jumlah) {
                $db->transRollback();
                $pesanStok = $sisa > 0 ? 'Stok tiket ' . $tiket['ticket_name'] . ' tinggal ' . $sisa . '.' : 'Tiket ' . $tiket['ticket_name'] . ' sudah habis.';

                return redirect()->to(site_url('events/' . $slug))->with('error', $pesanStok . ' Silakan kurangi jumlah pesanan.');
            }

            // harga dari database, nilai harga dari browser diabaikan
            $subtotalBaris = (float) $tiket['price'] * $jumlah;
            $subtotal += $subtotalBaris;
            $baris[] = ['id' => $idTiket, 'jumlah' => $jumlah, 'harga' => $tiket['price'], 'subtotal' => $subtotalBaris];

            // potong stok: tambah reserved
            $db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$jumlah, $idTiket]);
        }

        // hitung total: harga x jumlah + biaya admin - diskon
        $biayaAdmin = (float) config('Tiketin')->adminFee;
        $diskon = 0;
        $total = $subtotal + $biayaAdmin - $diskon;

        // simpan booking dengan batas waktu bayar
        $batas = (int) config('Tiketin')->paymentTimeLimit;
        $db->table('bookings')->insert([
            'booking_code' => kode_booking(), 'user_id' => user_id(), 'event_id' => (int) $event['id'],
            'buyer_name' => $pembeli['buyer_name'], 'buyer_email' => $pembeli['buyer_email'], 'buyer_phone' => $pembeli['buyer_phone'],
            'booking_date' => date('Y-m-d H:i:s'), 'subtotal' => $subtotal, 'admin_fee' => $biayaAdmin, 'discount' => $diskon,
            'total_amount' => $total, 'status' => 'pending', 'expired_at' => date('Y-m-d H:i:s', strtotime('+' . $batas . ' minutes')),
        ]);
        $idBooking = (int) $db->insertID();

        // simpan item booking
        foreach ($baris as $b) {
            $db->table('booking_items')->insert([
                'booking_id' => $idBooking, 'ticket_category_id' => $b['id'], 'quantity' => $b['jumlah'],
                'unit_price' => $b['harga'], 'subtotal' => $b['subtotal'], 'attendees' => json_encode($peserta[$b['id']], JSON_UNESCAPED_UNICODE),
            ]);
        }

        if (! $db->transCommit()) {
            $db->transRollback();

            return redirect()->back()->withInput()->with('error', 'Booking gagal disimpan. Coba lagi.');
        }
        $booking = $db->table('bookings')->where('id', $idBooking)->get()->getRowArray();
        catat_log('booking_buat', 'Membuat booking ' . $booking['booking_code'] . ' total ' . $total);

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with('success', 'Booking terbentuk. Selesaikan pembayaran sebelum batas waktu.');
    }

    // daftar pesanan milik customer
    public function index()
    {
        (new BookingModel())->expireOld();
        $model = new BookingModel();
        $booking = $model->denganAcara()->where('bookings.user_id', user_id())->orderBy('bookings.id', 'DESC')->paginate(10);

        return view('customer/bookings', ['booking' => $booking, 'pager' => $model->pager]);
    }

    // detail pesanan: status, hitung mundur, tombol bayar dan batalkan
    public function show($kode)
    {
        (new BookingModel())->expireOld();
        $booking = $this->ambilMilikSendiri($kode);
        $db = db_connect();

        $items = $db->table('booking_items i')->select('i.*, t.ticket_name')->join('ticket_categories t', 't.id = i.ticket_category_id')
            ->where('i.booking_id', $booking['id'])->get()->getResultArray();
        $pembayaran = $db->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getRowArray();
        $tiket = $db->table('e_tickets e')->select('e.*, t.ticket_name')->join('booking_items i', 'i.id = e.booking_item_id')
            ->join('ticket_categories t', 't.id = i.ticket_category_id')->where('i.booking_id', $booking['id'])->orderBy('e.id')->get()->getResultArray();

        return view('customer/booking_detail', ['booking' => $booking, 'items' => $items, 'pembayaran' => $pembayaran, 'tiket' => $tiket]);
    }

    // customer membatalkan booking yang belum dibayar
    public function cancel($kode)
    {
        $booking = $this->ambilMilikSendiri($kode);
        $ok = (new BookingModel())->tutupBooking($booking['id'], 'cancelled');
        if (! $ok) {
            return redirect()->back()->with('error', 'Booking ini tidak bisa dibatalkan karena statusnya bukan Pending.');
        }
        catat_log('booking_batal', 'Membatalkan booking ' . $kode);

        return redirect()->to(site_url('customer/bookings/' . $kode))->with('success', 'Booking dibatalkan dan stok dikembalikan.');
    }

    // ---------- bagian pembantu ----------

    // booking harus milik user yang login, kalau bukan tampil 404
    private function ambilMilikSendiri($kode)
    {
        $booking = (new BookingModel())->denganAcara()->where('bookings.booking_code', $kode)->where('bookings.user_id', user_id())->first();
        if ($booking === null) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        return $booking;
    }

    // acara harus published dan belum lewat
    private function ambilEventTerbuka($slug)
    {
        $event = (new EventModel())->where('slug', $slug)->where('status', 'published')->first();
        if ($event === null || $event['event_date'] < date('Y-m-d')) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan atau sudah berlalu.');
        }

        return $event;
    }

    // ubah input qty[id]=jumlah menjadi [id => jumlah] yang bersih (angka bulat lebih dari 0)
    private function bacaPilihan($qty)
    {
        $hasil = [];
        foreach ((array) $qty as $id => $jumlah) {
            $id = (int) $id;
            $jumlah = (int) $jumlah;
            if ($id > 0 && $jumlah > 0) {
                $hasil[$id] = $jumlah;
            }
        }

        return $hasil;
    }

    // data baris ringkasan dari database untuk halaman checkout
    private function hitungBaris($event, $pilihan)
    {
        $baris = [];
        $galat = [];
        foreach ($pilihan as $id => $jumlah) {
            $tiket = db_connect()->table('ticket_categories')->where('id', $id)->where('event_id', $event['id'])->get()->getRowArray();
            if ($tiket === null) {
                $galat[] = 'Kategori tiket tidak ditemukan.';
                continue;
            }
            if (status_penjualan($tiket) === 'habis') {
                $galat[] = 'Tiket ' . $tiket['ticket_name'] . ' sudah habis.';
                continue;
            }
            if (status_penjualan($tiket) !== 'dijual') {
                $galat[] = 'Tiket ' . $tiket['ticket_name'] . ' sedang tidak dijual.';
                continue;
            }
            if ($jumlah > (int) $tiket['max_per_order']) {
                $galat[] = 'Maksimal ' . $tiket['max_per_order'] . ' tiket ' . $tiket['ticket_name'] . ' per pesanan.';
                continue;
            }
            if (stok_tersedia($tiket) < $jumlah) {
                $galat[] = 'Stok tiket ' . $tiket['ticket_name'] . ' tinggal ' . max(stok_tersedia($tiket), 0) . '.';
                continue;
            }
            $baris[] = ['id' => $id, 'nama' => $tiket['ticket_name'], 'harga' => $tiket['price'], 'jumlah' => $jumlah, 'subtotal' => (float) $tiket['price'] * $jumlah];
        }

        return [$baris, $galat];
    }
}
