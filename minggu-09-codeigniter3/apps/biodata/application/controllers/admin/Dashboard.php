<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller
{
    protected $wajib_login = TRUE;

    public function index()
    {
        $this->load->model(array('Mahasiswa_model', 'User_model'));
        $this->render('admin/dashboard', array(
            'title'        => 'Dashboard',
            'total'        => $this->Mahasiswa_model->hitung(),
            'angkatan'     => $this->Mahasiswa_model->per_angkatan(),
            'terbaru'      => $this->Mahasiswa_model->terbaru(5),
            'jumlah_user'  => $this->User_model->jumlah(),
        ));
    }
}
