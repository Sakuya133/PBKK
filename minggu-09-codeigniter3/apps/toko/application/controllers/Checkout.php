<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Checkout extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('pelanggan');

    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->model(array('Pesanan_model' => 'pesanan', 'User_model' => 'users'));
    }

    public function index()
    {
        $rows = $this->belanja->isi();
        if (!$rows) {
            $this->session->set_flashdata('err', 'Keranjang masih kosong.');
            redirect('keranjang');
        }
        $this->_tampil($rows);
    }

    public function proses()
    {
        $this->harus_post();
        $kurir = $this->config->item('kurir');
        $this->form_validation->set_rules('nama_penerima', 'Nama penerima', 'trim|required|max_length[100]');
        $this->form_validation->set_rules('telp', 'No. telepon', 'trim|required|regex_match[/^[0-9+\- ]{8,20}$/]');
        $this->form_validation->set_rules('alamat', 'Alamat', 'trim|required|min_length[10]|max_length[250]');
        $this->form_validation->set_rules('kurir', 'Kurir', 'required|in_list[' . implode(',', array_keys($kurir)) . ']');
        $this->form_validation->set_rules('metode_bayar', 'Metode pembayaran', 'required|in_list[transfer,cod]');
        if (!$this->form_validation->run()) {
            $this->_tampil($this->belanja->isi());
            return;
        }
        list($ok, $hasil) = $this->pesanan->buat($this->user['id'], $this->belanja->data(), array(
            'nama_penerima' => $this->input->post('nama_penerima', TRUE), 'telp' => $this->input->post('telp', TRUE),
            'alamat' => $this->input->post('alamat', TRUE), 'kurir' => $this->input->post('kurir'),
            'metode_bayar' => $this->input->post('metode_bayar'),
        ));
        if (!$ok) {
            $this->session->set_flashdata('err', $hasil);
            redirect('keranjang');
        }
        $this->belanja->kosongkan();
        $this->session->set_flashdata('ok', 'Pesanan berhasil dibuat. Silakan lanjutkan pembayaran.');
        redirect('pesanan/' . $hasil);
    }

    private function _tampil($rows)
    {
        $profil = $this->users->find($this->user['id']);
        $this->render('checkout/index', array('title' => 'Checkout', 'rows' => $rows, 'profil' => $profil,
            'kurir' => $this->config->item('kurir'), 'metode' => $this->config->item('metode_bayar')));
    }
}
