<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('admin');

    public function index()
    {
        $this->load->model(array('Pesanan_model' => 'pesanan', 'Produk_model' => 'produk'));
        $this->render('admin/dashboard', array(
            'title' => 'Dashboard', 'r' => $this->pesanan->ringkasan(), 'menipis' => $this->produk->stok_menipis(5),
            'terbaru' => array_slice($this->pesanan->semua(), 0, 5), 'jumlah_produk' => $this->db->count_all('produk'),
        ), 'admin');
    }
}
