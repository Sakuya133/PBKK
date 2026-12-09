<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Prodi extends Crud_Controller
{
    protected $tabel = 'prodi';
    protected $judul = 'Program Studi';
    protected $slug  = 'prodi';
    protected $kolom = array('Kode' => 'kode', 'Nama' => 'nama');

    protected function siapkan()
    {
        $this->fields = array(
            'kode' => array('label' => 'Kode', 'type' => 'text', 'rules' => 'trim|required|max_length[10]|callback__unik[kode]'),
            'nama' => array('label' => 'Nama', 'type' => 'text', 'rules' => 'trim|required|max_length[100]'),
        );
    }
}
