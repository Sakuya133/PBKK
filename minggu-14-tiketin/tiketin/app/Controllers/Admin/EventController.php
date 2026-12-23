<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventCategoryModel;
use App\Models\EventModel;

// kelola acara (FR-008 sampai FR-015). Admin melihat semua acara, organizer hanya acaranya sendiri.
class EventController extends BaseController
{
    // daftar acara dengan pencarian dan filter
    public function index()
    {
        $q      = trim((string) $this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');

        // susun query
        $model = new EventModel();
        $model->select('events.*, event_categories.category_name, users.name AS organizer_name,
            (SELECT COALESCE(SUM(quota),0) FROM ticket_categories t WHERE t.event_id = events.id) AS total_kuota,
            (SELECT COALESCE(SUM(sold_qty),0) FROM ticket_categories t WHERE t.event_id = events.id) AS total_terjual', false)
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id');

        // organizer hanya melihat acaranya sendiri
        if (peran() === 'organizer') {
            $model->where('events.organizer_id', user_id());
        }
        if ($q !== '') {
            $model->groupStart()->like('events.event_name', $q)->orLike('events.venue', $q)->groupEnd();
        }
        if (in_array($status, ['draft', 'published', 'archived'], true)) {
            $model->where('events.status', $status);
        }
        $events = $model->orderBy('events.event_date', 'DESC')->paginate(10);

        return view('admin/events/index', ['events' => $events, 'pager' => $model->pager, 'q' => $q, 'status' => $status]);
    }

    // halaman kelola satu acara: ringkasan, kategori tiket, petugas
    public function show($id)
    {
        $event = ambil_event($id);
        $db    = db_connect();

        $kategori = $db->table('event_categories')->where('id', $event['category_id'])->get()->getRowArray();
        $penyelenggara = $db->table('users')->select('name, email')->where('id', $event['organizer_id'])->get()->getRowArray();
        $tiket = $db->table('ticket_categories')->where('event_id', $event['id'])->orderBy('price', 'ASC')->get()->getResultArray();
        $petugas = $db->table('event_officers eo')->select('eo.id, eo.assigned_at, u.name, u.email')
            ->join('users u', 'u.id = eo.officer_id')->where('eo.event_id', $event['id'])->get()->getResultArray();
        $semuaPetugas = $db->table('users u')->select('u.id, u.name, u.email')->join('roles r', 'r.id = u.role_id')
            ->where('r.role_name', 'officer')->where('u.status', 'active')->where('u.deleted_at', null)->orderBy('u.name')->get()->getResultArray();

        return view('admin/events/show', [
            'event' => $event, 'kategori' => $kategori, 'penyelenggara' => $penyelenggara,
            'tiket' => $tiket, 'petugas' => $petugas, 'semuaPetugas' => $semuaPetugas,
        ]);
    }

    public function new()
    {
        return view('admin/events/form', ['event' => null, 'kategori' => (new EventCategoryModel())->orderBy('category_name')->findAll(), 'organizers' => $this->daftarOrganizer()]);
    }

    // simpan acara baru
    public function create()
    {
        $data = $this->dataForm();
        if (! $this->validateData($data, $this->aturan(), $this->pesan()) || ($galat = $this->cekJam($data)) !== true) {
            $errors = $this->validator->getErrors() ?: ['jam' => $galat ?? ''];

            return redirect()->back()->withInput()->with('errors', $errors);
        }

        // unggah poster bila ada
        $poster = null;
        $berkas = $this->request->getFile('poster');
        if ($berkas !== null && $berkas->getError() !== UPLOAD_ERR_NO_FILE) {
            [$ok, $hasil] = simpan_poster($berkas);
            if (! $ok) {
                return redirect()->back()->withInput()->with('errors', ['poster' => $hasil]);
            }
            $poster = $hasil;
        }

        // organizer otomatis menjadi pemilik, admin boleh memilih organizer
        $organizerId = peran() === 'organizer' ? user_id() : (int) $data['organizer_id'];
        $id = (new EventModel())->insert([
            'organizer_id' => $organizerId, 'category_id' => (int) $data['category_id'], 'event_name' => $data['event_name'],
            'slug' => slug_unik($data['event_name']), 'description' => $data['description'], 'poster' => $poster,
            'event_date' => $data['event_date'], 'start_time' => $data['start_time'], 'end_time' => $data['end_time'],
            'venue' => $data['venue'], 'address' => $data['address'], 'status' => $data['status'],
        ]);
        catat_log('event_tambah', 'Menambah acara #' . $id . ' ' . $data['event_name']);

        return redirect()->to(site_url('admin/events/' . $id))->with('success', 'Acara tersimpan. Tambahkan kategori tiketnya.');
    }

    public function edit($id)
    {
        $event = ambil_event($id);

        return view('admin/events/form', ['event' => $event, 'kategori' => (new EventCategoryModel())->orderBy('category_name')->findAll(), 'organizers' => $this->daftarOrganizer()]);
    }

    // ubah acara
    public function update($id)
    {
        $event = ambil_event($id);
        $data  = $this->dataForm();
        if (! $this->validateData($data, $this->aturan(), $this->pesan()) || ($galat = $this->cekJam($data)) !== true) {
            $errors = $this->validator->getErrors() ?: ['jam' => $galat ?? ''];

            return redirect()->back()->withInput()->with('errors', $errors);
        }

        // poster baru menggantikan poster lama
        $poster = $event['poster'];
        $berkas = $this->request->getFile('poster');
        if ($berkas !== null && $berkas->getError() !== UPLOAD_ERR_NO_FILE) {
            [$ok, $hasil] = simpan_poster($berkas);
            if (! $ok) {
                return redirect()->back()->withInput()->with('errors', ['poster' => $hasil]);
            }
            hapus_poster($poster);
            $poster = $hasil;
        }

        // slug tidak diubah supaya alamat acara tetap sama
        $ubah = [
            'category_id' => (int) $data['category_id'], 'event_name' => $data['event_name'], 'description' => $data['description'],
            'poster' => $poster, 'event_date' => $data['event_date'], 'start_time' => $data['start_time'], 'end_time' => $data['end_time'],
            'venue' => $data['venue'], 'address' => $data['address'], 'status' => $data['status'],
        ];
        if (peran() === 'admin' && (int) $data['organizer_id'] > 0) {
            $ubah['organizer_id'] = (int) $data['organizer_id'];
        }
        (new EventModel())->update((int) $id, $ubah);
        catat_log('event_ubah', 'Mengubah acara #' . $id);

        return redirect()->to(site_url('admin/events/' . $id))->with('success', 'Acara berhasil diperbarui.');
    }

    // arsipkan acara: hilang dari katalog, data transaksi tetap ada
    public function archive($id)
    {
        ambil_event($id);
        (new EventModel())->update((int) $id, ['status' => 'archived']);
        catat_log('event_arsip', 'Mengarsipkan acara #' . $id);

        return redirect()->to(site_url('admin/events'))->with('success', 'Acara diarsipkan.');
    }

    // hapus (soft delete). Ditolak bila masih ada booking pending atau lunas, arsipkan saja.
    public function delete($id)
    {
        ambil_event($id);
        $aktif = db_connect()->table('bookings')->where('event_id', (int) $id)->whereIn('status', ['pending', 'paid'])->countAllResults();
        if ($aktif > 0) {
            return redirect()->back()->with('error', 'Acara punya booking pending atau lunas. Arsipkan acara ini, jangan dihapus.');
        }
        (new EventModel())->delete((int) $id);
        catat_log('event_hapus', 'Menghapus acara #' . $id);

        return redirect()->to(site_url('admin/events'))->with('success', 'Acara dihapus.');
    }

    // tugaskan petugas ke acara (tabel event_officers)
    public function assignOfficer($id)
    {
        ambil_event($id);
        $officerId = (int) $this->request->getPost('officer_id');
        $db = db_connect();

        // pastikan yang dipilih benar-benar user berperan officer
        $officer = $db->table('users u')->select('u.id')->join('roles r', 'r.id = u.role_id')
            ->where('u.id', $officerId)->where('r.role_name', 'officer')->where('u.deleted_at', null)->get()->getRowArray();
        if ($officer === null) {
            return redirect()->back()->with('error', 'Petugas tidak valid.');
        }
        $sudah = $db->table('event_officers')->where('event_id', (int) $id)->where('officer_id', $officerId)->countAllResults();
        if ($sudah > 0) {
            return redirect()->back()->with('error', 'Petugas sudah ditugaskan di acara ini.');
        }
        $db->table('event_officers')->insert(['event_id' => (int) $id, 'officer_id' => $officerId, 'assigned_at' => date('Y-m-d H:i:s')]);
        catat_log('petugas_tugaskan', 'Menugaskan petugas #' . $officerId . ' ke acara #' . $id);

        return redirect()->to(site_url('admin/events/' . $id))->with('success', 'Petugas ditugaskan.');
    }

    public function removeOfficer($id, $idTugas)
    {
        ambil_event($id);
        db_connect()->table('event_officers')->where('id', (int) $idTugas)->where('event_id', (int) $id)->delete();
        catat_log('petugas_cabut', 'Mencabut penugasan #' . $idTugas . ' dari acara #' . $id);

        return redirect()->to(site_url('admin/events/' . $id))->with('success', 'Penugasan petugas dicabut.');
    }

    // ---------- bagian pembantu ----------

    private function daftarOrganizer()
    {
        return db_connect()->table('users u')->select('u.id, u.name, u.email')->join('roles r', 'r.id = u.role_id')
            ->where('r.role_name', 'organizer')->where('u.deleted_at', null)->orderBy('u.name')->get()->getResultArray();
    }

    private function dataForm()
    {
        $post = $this->request->getPost();
        $ambil = static fn ($k) => trim((string) ($post[$k] ?? ''));

        return [
            'organizer_id' => $ambil('organizer_id'), 'category_id' => $ambil('category_id'), 'event_name' => $ambil('event_name'),
            'description' => $ambil('description'), 'event_date' => $ambil('event_date'), 'start_time' => $ambil('start_time'),
            'end_time' => $ambil('end_time'), 'venue' => $ambil('venue'), 'address' => $ambil('address'), 'status' => $ambil('status'),
        ];
    }

    private function aturan()
    {
        return [
            'category_id' => 'required|is_natural_no_zero|is_not_unique[event_categories.id]',
            'event_name'  => 'required|min_length[3]|max_length[150]',
            'description' => 'permit_empty|max_length[5000]',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
            'end_time'    => 'required|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
            'venue'       => 'required|max_length[150]',
            'address'     => 'required|max_length[255]',
            'status'      => 'required|in_list[draft,published,archived]',
        ];
    }

    private function pesan()
    {
        return [
            'category_id' => ['required' => 'Kategori acara wajib dipilih.', 'is_not_unique' => 'Kategori acara tidak valid.'],
            'event_name'  => ['required' => 'Nama acara wajib diisi.', 'min_length' => 'Nama acara minimal 3 karakter.'],
            'event_date'  => ['required' => 'Tanggal acara wajib diisi.', 'valid_date' => 'Format tanggal tidak valid.'],
            'start_time'  => ['required' => 'Jam mulai wajib diisi.', 'regex_match' => 'Format jam mulai tidak valid.'],
            'end_time'    => ['required' => 'Jam selesai wajib diisi.', 'regex_match' => 'Format jam selesai tidak valid.'],
            'venue'       => ['required' => 'Nama lokasi wajib diisi.'],
            'address'     => ['required' => 'Alamat wajib diisi.'],
            'status'      => ['in_list' => 'Status tidak valid.'],
        ];
    }

    // jam selesai harus setelah jam mulai
    private function cekJam($data)
    {
        return $data['end_time'] > $data['start_time'] ? true : 'Jam selesai harus setelah jam mulai.';
    }
}
