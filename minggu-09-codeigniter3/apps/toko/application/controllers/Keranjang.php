<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Keranjang extends MY_Controller
{
    public function index()
    {
        $this->render('keranjang/index', array('title' => 'Keranjang', 'rows' => $this->belanja->isi()));
    }

    public function tambah()
    {
        $this->harus_post();
        $id = (int) $this->input->post('produk_id');
        $p = $this->db->get_where('produk', array('id' => $id, 'aktif' => 1))->row();
        if (!$p) {
            $this->session->set_flashdata('err', 'Produk tidak ditemukan.');
            redirect('katalog');
        }
        $this->belanja->tambah($id, max(1, (int) $this->input->post('qty')));
        $this->session->set_flashdata('ok', $p->nama . ' ditambahkan ke keranjang.');
        redirect($this->input->post('kembali') === 'keranjang' ? 'keranjang' : 'produk/' . $p->slug);
    }

    public function ubah()
    {
        $this->harus_post();
        $this->belanja->ubah((int) $this->input->post('produk_id'), (int) $this->input->post('qty'));
        redirect('keranjang');
    }

    public function hapus($id)
    {
        $this->harus_post();
        $this->belanja->hapus($id);
        $this->session->set_flashdata('ok', 'Produk dihapus dari keranjang.');
        redirect('keranjang');
    }
}
