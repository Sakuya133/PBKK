<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Kelola_produk extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('admin');
    private $_id = 0;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('form_validation', 'image_upload'));
        $this->load->model(array('Produk_model' => 'produk', 'Kategori_model' => 'kategori'));
    }

    public function index()
    {
        $q = trim((string) $this->input->get('q', TRUE));
        $this->render('admin/produk_index', array('title' => 'Kelola Produk', 'q' => $q,
            'rows' => $this->produk->cari(array('semua' => TRUE, 'q' => $q, 'kategori' => '', 'urut' => 'nama'), 200, 0)), 'admin');
    }

    public function tambah() { $this->_form(NULL); }

    public function edit($id)
    {
        $p = $this->produk->find($id);
        if (!$p) { show_404(); }
        $this->_form($p);
    }

    public function hapus($id)
    {
        $this->harus_post();
        $p = $this->produk->find($id);
        if (!$p) { show_404(); }
        if ($this->produk->dipesan($p->id)) {
            // Sudah ada di riwayat pesanan: cukup dinonaktifkan agar riwayat tetap utuh
            $this->produk->simpan(array('aktif' => 0), $p->id);
            $this->session->set_flashdata('ok', $p->nama . ' sudah pernah dipesan sehingga hanya dinonaktifkan.');
        } else {
            $this->produk->hapus($p->id);
            $this->image_upload->hapus($p->gambar, 'produk');
            $this->session->set_flashdata('ok', 'Produk dihapus.');
        }
        redirect('admin/produk');
    }

    private function _form($p)
    {
        $this->form_validation->set_rules('nama', 'Nama', 'trim|required|max_length[120]');
        $this->form_validation->set_rules('kategori_id', 'Kategori', 'required|integer');
        $this->form_validation->set_rules('harga', 'Harga', 'trim|required|integer|greater_than[0]|less_than[100000000]');
        $this->form_validation->set_rules('stok', 'Stok', 'trim|required|integer|greater_than_equal_to[0]|less_than[100000]');
        $this->form_validation->set_rules('deskripsi', 'Deskripsi', 'trim|max_length[2000]');
        $this->form_validation->set_rules('spesifikasi', 'Spesifikasi', 'trim|max_length[2000]');
        if ($this->form_validation->run()) {
            $gambar = $this->image_upload->simpan('gambar', 'produk');
            if ($this->image_upload->error === '') {
                $data = array(
                    'nama' => $this->input->post('nama', TRUE), 'kategori_id' => (int) $this->input->post('kategori_id'),
                    'harga' => (int) $this->input->post('harga'), 'stok' => (int) $this->input->post('stok'),
                    'deskripsi' => $this->input->post('deskripsi', TRUE) ?: NULL, 'spesifikasi' => $this->input->post('spesifikasi', TRUE) ?: NULL,
                    'aktif' => $this->input->post('aktif') ? 1 : 0,
                    'slug' => $this->produk->slug_unik($this->input->post('nama', TRUE), $p ? $p->id : 0),
                );
                if ($gambar !== NULL) { $data['gambar'] = $gambar; }
                $this->produk->simpan($data, $p ? $p->id : 0);
                if ($p && $gambar !== NULL) { $this->image_upload->hapus($p->gambar, 'produk'); }   // ganti gambar: hapus file lama
                $this->session->set_flashdata('ok', 'Produk berhasil disimpan.');
                redirect('admin/produk');
            }
            $this->session->set_flashdata('err', 'Upload gagal: ' . $this->image_upload->error);
        }
        $this->render('admin/produk_form', array('title' => $p ? 'Edit Produk' : 'Tambah Produk', 'p' => $p,
            'kategori' => $this->kategori->semua()), 'admin');
    }
}
