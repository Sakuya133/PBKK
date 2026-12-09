<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Riwayat pesanan pelanggan, upload bukti transfer, dan pembatalan. */
class Pesanan extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('pelanggan');

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Pesanan_model', 'pesanan');
        $this->load->library('image_upload');
    }

    public function index()
    {
        $this->render('pesanan/index', array('title' => 'Pesanan Saya', 'rows' => $this->pesanan->milik_user($this->user['id'])));
    }

    public function detail($id)
    {
        $p = $this->_milik($id);
        $this->render('pesanan/detail', array('title' => $p->kode, 'p' => $p, 'items' => $this->pesanan->items($p->id),
            'rekening' => $this->config->item('rekening'), 'admin' => FALSE));
    }

    public function bukti($id)
    {
        $this->harus_post();
        $p = $this->_milik($id);
        if ($p->status !== 'Menunggu Pembayaran' || $p->metode_bayar !== 'transfer') {
            $this->session->set_flashdata('err', 'Bukti transfer hanya dapat diunggah untuk pesanan transfer yang menunggu pembayaran.');
            redirect('pesanan/' . $p->id);
        }
        $berkas = $this->image_upload->simpan('bukti', 'bukti', TRUE);
        if ($berkas === NULL) {
            $this->session->set_flashdata('err', $this->image_upload->error !== '' ? 'Upload gagal: ' . $this->image_upload->error : 'Pilih berkas gambar terlebih dahulu.');
        } else {
            $this->image_upload->hapus($p->bukti_bayar, 'bukti');
            $this->pesanan->set_bukti($p->id, $berkas);
            $this->session->set_flashdata('ok', 'Bukti transfer berhasil diunggah. Admin akan memverifikasi pembayaran Anda.');
        }
        redirect('pesanan/' . $p->id);
    }

    /** Bukti disajikan lewat controller agar hanya pemilik dan admin yang dapat melihat. */
    public function lihat_bukti($id)
    {
        $p = $this->_milik($id);
        $path = FCPATH . 'uploads/bukti/' . $p->bukti_bayar;
        if (!$p->bukti_bayar || !preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png)$/', $p->bukti_bayar) || !is_file($path)) { show_404(); }
        $this->output->set_content_type(pathinfo($path, PATHINFO_EXTENSION) === 'png' ? 'image/png' : 'image/jpeg')->set_output(file_get_contents($path));
    }

    public function batal($id)
    {
        $this->harus_post();
        $p = $this->_milik($id);
        if ($p->status !== 'Menunggu Pembayaran') {
            $this->session->set_flashdata('err', 'Hanya pesanan yang menunggu pembayaran yang dapat dibatalkan.');
        } else {
            list($ok, $teks) = $this->pesanan->ubah_status($p->id, 'Dibatalkan');
            $this->session->set_flashdata($ok ? 'ok' : 'err', $ok ? 'Pesanan dibatalkan.' : $teks);
        }
        redirect('pesanan/' . $p->id);
    }

    /** Pesanan harus milik pengguna yang login. */
    private function _milik($id)
    {
        $p = $this->pesanan->find($id);
        if (!$p) { show_404(); }
        if ((int) $p->user_id !== (int) $this->user['id']) { $this->tolak(); }
        return $p;
    }
}
