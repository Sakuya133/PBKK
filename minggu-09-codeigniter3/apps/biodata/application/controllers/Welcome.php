<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Halaman Welcome kustom: beranda portofolio. */
class Welcome extends MY_Controller
{
    public function index()
    {
        $this->config->load('profil');
        $data = array('title' => 'Beranda', 'profil' => $this->config->item('profil'));
        $this->render('halaman/beranda', $data, 'public');
    }
}
