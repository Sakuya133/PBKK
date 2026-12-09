<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Laporan extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('admin');

    public function index()
    {
        $this->load->model('Pesanan_model', 'pesanan');
        $rows = $this->pesanan->laporan_bulanan();
        $maks = 0;
        foreach ($rows as $r) { $maks = max($maks, (int) $r->total); }
        $this->render('admin/laporan', array('title' => 'Laporan Penjualan', 'rows' => $rows, 'maks' => $maks,
            'terlaris' => $this->pesanan->terlaris(5)), 'admin');
    }
}
