<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Kelola_kategori extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('admin');

    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->model('Kategori_model', 'kategori');
    }

    public function index()
    {
        $this->render('admin/kategori_index', array('title' => 'Kelola Kategori', 'rows' => $this->kategori->semua()), 'admin');
    }

    public function tambah() { $this->_form(NULL); }

    public function edit($id)
    {
        $k = $this->kategori->find($id);
        if (!$k) { show_404(); }
        $this->_form($k);
    }

    public function hapus($id)
    {
        $this->harus_post();
        $k = $this->kategori->find($id);
        if (!$k) { show_404(); }
        if ($this->kategori->jumlah_produk($k->id) > 0) {
            $this->session->set_flashdata('err', 'Kategori masih memiliki produk dan tidak dapat dihapus.');
        } else {
            $this->kategori->hapus($k->id);
            $this->session->set_flashdata('ok', 'Kategori dihapus.');
        }
        redirect('admin/kategori');
    }

    private function _form($k)
    {
        $this->form_validation->set_rules('nama', 'Nama kategori', 'trim|required|max_length[60]');
        if ($this->form_validation->run()) {
            $nama = $this->input->post('nama', TRUE);
            $this->kategori->simpan(array('nama' => $nama, 'slug' => $this->kategori->slug_unik($nama, $k ? $k->id : 0)), $k ? $k->id : 0);
            $this->session->set_flashdata('ok', 'Kategori berhasil disimpan.');
            redirect('admin/kategori');
        }
        $this->render('admin/kategori_form', array('title' => $k ? 'Edit Kategori' : 'Tambah Kategori', 'k' => $k), 'admin');
    }
}
