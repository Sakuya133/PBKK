<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TicketCategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;

// kategori tiket per acara: harga, kuota, maks per pesanan, periode jual (FR-018 sampai FR-025)
class TicketController extends BaseController
{
    public function new($idEvent)
    {
        $event = ambil_event($idEvent);

        return view('admin/tickets/form', ['event' => $event, 'tiket' => null]);
    }

    // simpan kategori tiket baru
    public function create($idEvent)
    {
        $event = ambil_event($idEvent);
        $data  = $this->dataForm();
        if (! $this->validateData($data, $this->aturan(), $this->pesan()) || ($galat = $this->cekPeriode($data)) !== true) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors() ?: ['periode' => $galat]);
        }
        $id = (new TicketCategoryModel())->insert([
            'event_id' => (int) $event['id'], 'ticket_name' => $data['ticket_name'], 'price' => $data['price'], 'quota' => (int) $data['quota'],
            'max_per_order' => (int) $data['max_per_order'], 'sale_start' => $data['sale_start'], 'sale_end' => $data['sale_end'],
            'status' => $data['status'], 'reserved_qty' => 0, 'sold_qty' => 0,
        ]);
        catat_log('tiket_tambah', 'Menambah kategori tiket #' . $id . ' pada acara #' . $event['id']);

        return redirect()->to(site_url('admin/events/' . $event['id']))->with('success', 'Kategori tiket ditambahkan.');
    }

    public function edit($idEvent, $idTiket)
    {
        $event = ambil_event($idEvent);

        return view('admin/tickets/form', ['event' => $event, 'tiket' => $this->ambilTiket($event, $idTiket)]);
    }

    // ubah kategori tiket
    public function update($idEvent, $idTiket)
    {
        $event = ambil_event($idEvent);
        $tiket = $this->ambilTiket($event, $idTiket);
        $data  = $this->dataForm();
        if (! $this->validateData($data, $this->aturan(), $this->pesan()) || ($galat = $this->cekPeriode($data)) !== true) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors() ?: ['periode' => $galat]);
        }

        // kuota tidak boleh lebih kecil dari tiket yang sudah dipesan atau terjual
        $terpakai = (int) $tiket['reserved_qty'] + (int) $tiket['sold_qty'];
        if ((int) $data['quota'] < $terpakai) {
            return redirect()->back()->withInput()->with('errors', ['quota' => 'Kuota tidak boleh kurang dari ' . $terpakai . ' (tiket yang sudah dipesan atau terjual).']);
        }
        (new TicketCategoryModel())->update((int) $idTiket, [
            'ticket_name' => $data['ticket_name'], 'price' => $data['price'], 'quota' => (int) $data['quota'],
            'max_per_order' => (int) $data['max_per_order'], 'sale_start' => $data['sale_start'], 'sale_end' => $data['sale_end'], 'status' => $data['status'],
        ]);
        catat_log('tiket_ubah', 'Mengubah kategori tiket #' . $idTiket);

        return redirect()->to(site_url('admin/events/' . $event['id']))->with('success', 'Kategori tiket diperbarui.');
    }

    // aktifkan atau nonaktifkan penjualan
    public function toggle($idEvent, $idTiket)
    {
        $event = ambil_event($idEvent);
        $tiket = $this->ambilTiket($event, $idTiket);
        $baru  = $tiket['status'] === 'active' ? 'inactive' : 'active';
        (new TicketCategoryModel())->update((int) $idTiket, ['status' => $baru]);
        catat_log('tiket_status', 'Kategori tiket #' . $idTiket . ' menjadi ' . $baru);

        return redirect()->back()->with('success', 'Penjualan tiket ' . ($baru === 'active' ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    // hapus kategori tiket, hanya bila belum pernah dipesan
    public function delete($idEvent, $idTiket)
    {
        $event = ambil_event($idEvent);
        $this->ambilTiket($event, $idTiket);
        $dipakai = db_connect()->table('booking_items')->where('ticket_category_id', (int) $idTiket)->countAllResults();
        if ($dipakai > 0) {
            return redirect()->back()->with('error', 'Kategori tiket sudah pernah dipesan. Nonaktifkan saja, jangan dihapus.');
        }
        (new TicketCategoryModel())->delete((int) $idTiket);
        catat_log('tiket_hapus', 'Menghapus kategori tiket #' . $idTiket);

        return redirect()->to(site_url('admin/events/' . $event['id']))->with('success', 'Kategori tiket dihapus.');
    }

    // kategori tiket harus milik acara di URL (cegah mengubah tiket acara lain)
    private function ambilTiket($event, $idTiket)
    {
        $tiket = (new TicketCategoryModel())->find((int) $idTiket);
        if ($tiket === null || (int) $tiket['event_id'] !== (int) $event['id']) {
            throw PageNotFoundException::forPageNotFound('Kategori tiket tidak ditemukan.');
        }

        return $tiket;
    }

    private function dataForm()
    {
        $post = $this->request->getPost();
        $ambil = static fn ($k) => trim((string) ($post[$k] ?? ''));

        return [
            'ticket_name' => $ambil('ticket_name'), 'price' => $ambil('price'), 'quota' => $ambil('quota'), 'max_per_order' => $ambil('max_per_order'),
            // input datetime-local memakai huruf T di tengah, diganti spasi
            'sale_start' => str_replace('T', ' ', $ambil('sale_start')), 'sale_end' => str_replace('T', ' ', $ambil('sale_end')), 'status' => $ambil('status'),
        ];
    }

    private function aturan()
    {
        return [
            'ticket_name'   => 'required|min_length[2]|max_length[80]',
            'price'         => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[99999999]',
            'quota'         => 'required|is_natural_no_zero|less_than_equal_to[100000]',
            'max_per_order' => 'required|is_natural_no_zero|less_than_equal_to[20]',
            'sale_start'    => 'required|valid_date[Y-m-d H:i]',
            'sale_end'      => 'required|valid_date[Y-m-d H:i]',
            'status'        => 'required|in_list[active,inactive]',
        ];
    }

    private function pesan()
    {
        return [
            'ticket_name'   => ['required' => 'Nama kategori tiket wajib diisi.'],
            'price'         => ['required' => 'Harga wajib diisi.', 'decimal' => 'Harga harus berupa angka.', 'greater_than_equal_to' => 'Harga tidak boleh negatif.'],
            'quota'         => ['required' => 'Kuota wajib diisi.', 'is_natural_no_zero' => 'Kuota harus bilangan bulat lebih dari 0.'],
            'max_per_order' => ['required' => 'Maksimal pembelian wajib diisi.', 'is_natural_no_zero' => 'Maksimal pembelian minimal 1.', 'less_than_equal_to' => 'Maksimal pembelian paling banyak 20.'],
            'sale_start'    => ['required' => 'Mulai penjualan wajib diisi.', 'valid_date' => 'Format mulai penjualan tidak valid.'],
            'sale_end'      => ['required' => 'Akhir penjualan wajib diisi.', 'valid_date' => 'Format akhir penjualan tidak valid.'],
        ];
    }

    private function cekPeriode($data)
    {
        if ($data['sale_end'] <= $data['sale_start']) {
            return 'Akhir penjualan harus setelah mulai penjualan.';
        }
        if ((int) $data['max_per_order'] > (int) $data['quota']) {
            return 'Maksimal pembelian tidak boleh lebih besar dari kuota.';
        }

        return true;
    }
}
