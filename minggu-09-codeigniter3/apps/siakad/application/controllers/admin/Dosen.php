<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Dosen extends Crud_Controller
{
    protected $tabel = 'dosen';
    protected $judul = 'Dosen';
    protected $slug  = 'dosen';
    protected $kolom = array('NIDN' => 'nidn', 'Nama' => 'nama', 'Prodi' => 'prodi');

    protected function siapkan()
    {
        $this->load->model('Opsi_model', 'opsi');
        $this->fields = array(
            'nidn' => array('label' => 'NIDN', 'type' => 'text', 'rules' => 'trim|required|exact_length[10]|numeric|callback__unik[nidn]'),
            'nama' => array('label' => 'Nama', 'type' => 'text', 'rules' => 'trim|required|max_length[100]'),
            'prodi_id' => array('label' => 'Program studi', 'type' => 'select', 'rules' => 'required|integer', 'options' => $this->opsi->prodi()),
        );
    }

    protected function daftar()
    {
        return $this->db->select('d.*, p.nama AS prodi')->from('dosen d')->join('prodi p', 'p.id = d.prodi_id')->order_by('d.nama')->get()->result();
    }

    /** Setiap dosen baru otomatis mendapat akun login (username = NIDN). */
    protected function sesudah_simpan($id, $data, $baru)
    {
        $this->opsi->sinkron_akun('dosen', $id, $data['nidn'], $data['nama'], 'dosen');
    }

    protected function sesudah_hapus($baris)
    {
        $this->opsi->hapus_akun($baris->user_id);
    }
}
