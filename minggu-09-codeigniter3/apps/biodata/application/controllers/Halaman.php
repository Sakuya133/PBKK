<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Halaman extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->config->load('profil');
    }

    public function tentang()
    {
        $this->render('halaman/tentang', array(
            'title'  => 'Tentang',
            'profil' => $this->config->item('profil'),
        ), 'public');
    }

    public function kontak()
    {
        $this->render('halaman/kontak', array(
            'title'  => 'Kontak',
            'profil' => $this->config->item('profil'),
        ), 'public');
    }

    /** Contoh route dengan parameter: /minat/kriptografi */
    public function minat($slug = '')
    {
        $profil = $this->config->item('profil');
        if (!isset($profil['minat'][$slug])) {
            show_404();
        }
        $this->render('halaman/minat', array(
            'title'  => $profil['minat'][$slug]['judul'],
            'profil' => $profil,
            'slug'   => $slug,
            'minat'  => $profil['minat'][$slug],
        ), 'public');
    }
}
