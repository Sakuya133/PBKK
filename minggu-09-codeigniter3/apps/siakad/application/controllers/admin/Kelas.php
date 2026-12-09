<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Kelas extends Crud_Controller
{
    protected $tabel = 'kelas';
    protected $judul = 'Kelas dan Jadwal';
    protected $slug  = 'kelas';
    protected $kolom = array('Periode' => 'periode', 'Kode' => 'kode', 'Mata kuliah' => 'matkul', 'Kelas' => 'nama', 'Dosen' => 'dosen',
        'Jadwal' => 'jadwal', 'Ruang' => 'ruang', 'Kuota' => 'kuota');

    protected function siapkan()
    {
        $this->load->model('Opsi_model', 'opsi');
        $this->fields = array(
            'matkul_id' => array('label' => 'Mata kuliah', 'type' => 'select', 'rules' => 'required|integer', 'options' => $this->opsi->matkul()),
            'dosen_id' => array('label' => 'Dosen pengampu', 'type' => 'select', 'rules' => 'required|integer', 'options' => $this->opsi->dosen()),
            'periode_id' => array('label' => 'Periode', 'type' => 'select', 'rules' => 'required|integer', 'options' => $this->opsi->periode()),
            'nama' => array('label' => 'Nama kelas', 'type' => 'text', 'rules' => 'trim|required|max_length[5]'),
            'hari' => array('label' => 'Hari', 'type' => 'select', 'rules' => 'required|in_list[Senin,Selasa,Rabu,Kamis,Jumat,Sabtu]',
                'options' => array_combine(array('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), array('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'))),
            'jam_mulai' => array('label' => 'Jam mulai', 'type' => 'time', 'rules' => 'trim|required|exact_length[5]|callback__format_jam'),
            'jam_selesai' => array('label' => 'Jam selesai', 'type' => 'time', 'rules' => 'trim|required|exact_length[5]|callback__format_jam'),
            'ruang' => array('label' => 'Ruang', 'type' => 'text', 'rules' => 'trim|required|max_length[20]'),
            'kuota' => array('label' => 'Kuota', 'type' => 'number', 'rules' => 'trim|required|integer|greater_than[0]|less_than_equal_to[500]'),
        );
    }

    protected function daftar()
    {
        return $this->db->query("SELECT ke.*, m.kode, m.nama AS matkul, d.nama AS dosen, p.nama AS periode,
                CONCAT(ke.hari, ' ', TIME_FORMAT(ke.jam_mulai, '%H:%i'), '-', TIME_FORMAT(ke.jam_selesai, '%H:%i')) AS jadwal
            FROM kelas ke JOIN matkul m ON m.id = ke.matkul_id JOIN dosen d ON d.id = ke.dosen_id JOIN periode p ON p.id = ke.periode_id
            ORDER BY ke.periode_id DESC, m.kode, ke.nama")->result();
    }

    /** Jam harus berformat HH:MM yang valid (24 jam). Dibuat sebagai callback karena tanda | pada regex memecah aturan. */
    public function _format_jam($jam)
    {
        if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $jam)) {
            $this->form_validation->set_message('_format_jam', '{field} harus berformat JJ:MM.');
            return FALSE;
        }
        return TRUE;
    }

    protected function validasi_ekstra($data, $id)
    {
        if ($data['jam_selesai'] <= $data['jam_mulai']) {
            return 'Jam selesai harus lebih besar dari jam mulai.';
        }
        $this->db->where(array('matkul_id' => $data['matkul_id'], 'periode_id' => $data['periode_id'], 'nama' => $data['nama']));
        if ($id) { $this->db->where('id !=', $id); }
        if ($this->db->count_all_results('kelas') > 0) {
            return 'Kelas dengan mata kuliah, periode, dan nama yang sama sudah ada.';
        }
        return '';
    }
}
