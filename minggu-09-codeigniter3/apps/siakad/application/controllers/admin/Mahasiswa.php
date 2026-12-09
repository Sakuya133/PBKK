<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Mahasiswa extends Crud_Controller
{
    protected $tabel = 'mahasiswa';
    protected $judul = 'Mahasiswa';
    protected $slug  = 'mahasiswa';
    protected $kolom = array('NRP' => 'nrp', 'Nama' => 'nama', 'Prodi' => 'prodi', 'Angkatan' => 'angkatan', 'Dosen wali' => 'wali');

    protected function siapkan()
    {
        $this->load->model('Opsi_model', 'opsi');
        $this->fields = array(
            'nrp' => array('label' => 'NRP', 'type' => 'text', 'rules' => 'trim|required|exact_length[10]|numeric|callback__unik[nrp]'),
            'nama' => array('label' => 'Nama', 'type' => 'text', 'rules' => 'trim|required|max_length[100]'),
            'prodi_id' => array('label' => 'Program studi', 'type' => 'select', 'rules' => 'required|integer', 'options' => $this->opsi->prodi()),
            'angkatan' => array('label' => 'Angkatan', 'type' => 'number', 'rules' => 'trim|required|integer|greater_than_equal_to[2000]|less_than_equal_to[' . date('Y') . ']'),
            'dosen_wali_id' => array('label' => 'Dosen wali', 'type' => 'select', 'rules' => 'trim|integer', 'options' => $this->opsi->dosen(), 'kosong' => TRUE),
        );
    }

    protected function daftar()
    {
        return $this->db->select('m.*, p.nama AS prodi, d.nama AS wali')->from('mahasiswa m')
            ->join('prodi p', 'p.id = m.prodi_id')->join('dosen d', 'd.id = m.dosen_wali_id', 'left')->order_by('m.nrp')->get()->result();
    }

    protected function sesudah_simpan($id, $data, $baru)
    {
        $this->opsi->sinkron_akun('mahasiswa', $id, $data['nrp'], $data['nama'], 'mahasiswa');
    }

    protected function sesudah_hapus($baris)
    {
        $this->opsi->hapus_akun($baris->user_id);
    }
}
