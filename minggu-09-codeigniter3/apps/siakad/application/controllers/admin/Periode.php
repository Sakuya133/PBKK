<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Periode extends Crud_Controller
{
    protected $tabel = 'periode';
    protected $judul = 'Periode Akademik';
    protected $slug  = 'periode';
    protected $kolom = array('Kode' => 'kode', 'Nama' => 'nama', 'Status' => 'status');

    protected function siapkan()
    {
        $this->fields = array(
            'kode' => array('label' => 'Kode', 'type' => 'text', 'rules' => 'trim|required|max_length[10]|callback__unik[kode]'),
            'nama' => array('label' => 'Nama', 'type' => 'text', 'rules' => 'trim|required|max_length[50]'),
            'aktif' => array('label' => 'Status', 'type' => 'select', 'rules' => 'required|in_list[0,1]',
                'options' => array(1 => 'Aktif', 0 => 'Tidak aktif')),
        );
    }

    protected function daftar()
    {
        return $this->db->select("p.*, IF(p.aktif = 1, 'Aktif', 'Tidak aktif') AS status", FALSE)->from('periode p')->order_by('p.id', 'DESC')->get()->result();
    }

    /** Hanya satu periode yang boleh aktif. */
    protected function sesudah_simpan($id, $data, $baru)
    {
        if ((int) $data['aktif'] === 1) {
            $this->db->where('id !=', (int) $id)->update('periode', array('aktif' => 0));
        }
    }
}
