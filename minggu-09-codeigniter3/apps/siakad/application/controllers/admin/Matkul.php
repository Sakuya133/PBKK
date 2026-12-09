<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Matkul extends Crud_Controller
{
    protected $tabel = 'matkul';
    protected $judul = 'Mata Kuliah';
    protected $slug  = 'matkul';
    protected $kolom = array('Kode' => 'kode', 'Nama' => 'nama', 'SKS' => 'sks', 'Semester' => 'semester', 'Prodi' => 'prodi');

    protected function siapkan()
    {
        $this->load->model('Opsi_model', 'opsi');
        $this->fields = array(
            'kode' => array('label' => 'Kode', 'type' => 'text', 'rules' => 'trim|required|max_length[10]|callback__unik[kode]'),
            'nama' => array('label' => 'Nama', 'type' => 'text', 'rules' => 'trim|required|max_length[100]'),
            'sks' => array('label' => 'SKS', 'type' => 'number', 'rules' => 'trim|required|integer|greater_than_equal_to[1]|less_than_equal_to[6]'),
            'semester' => array('label' => 'Semester', 'type' => 'number', 'rules' => 'trim|required|integer|greater_than_equal_to[1]|less_than_equal_to[8]'),
            'prodi_id' => array('label' => 'Program studi', 'type' => 'select', 'rules' => 'required|integer', 'options' => $this->opsi->prodi()),
        );
    }

    protected function daftar()
    {
        return $this->db->select('m.*, p.nama AS prodi')->from('matkul m')->join('prodi p', 'p.id = m.prodi_id')->order_by('m.kode')->get()->result();
    }
}
