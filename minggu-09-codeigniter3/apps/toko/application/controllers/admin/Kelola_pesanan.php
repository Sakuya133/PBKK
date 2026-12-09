<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Kelola_pesanan extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('admin');

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Pesanan_model', 'pesanan');
    }

    public function index()
    {
        $status = (string) $this->input->get('status', TRUE);
        if (!array_key_exists($status, $this->config->item('alur_status'))) { $status = ''; }
        $this->render('admin/pesanan_index', array('title' => 'Kelola Pesanan', 'rows' => $this->pesanan->semua($status),
            'status' => $status, 'daftar_status' => array_keys($this->config->item('alur_status'))), 'admin');
    }

    public function detail($id)
    {
        $p = $this->pesanan->find($id);
        if (!$p) { show_404(); }
        $alur = $this->config->item('alur_status');
        $this->render('admin/pesanan_detail', array('title' => $p->kode, 'p' => $p, 'items' => $this->pesanan->items($p->id),
            'berikut' => $alur[$p->status], 'rekening' => $this->config->item('rekening'), 'admin' => TRUE), 'admin');
    }

    public function status($id)
    {
        $this->harus_post();
        list($ok, $teks) = $this->pesanan->ubah_status($id, (string) $this->input->post('status'), (string) $this->input->post('resi', TRUE));
        $this->session->set_flashdata($ok ? 'ok' : 'err', $teks);
        redirect('admin/pesanan/' . (int) $id);
    }

    /** Bukti transfer hanya dapat dilihat admin dan pemilik pesanan. */
    public function bukti($id)
    {
        $p = $this->pesanan->find($id);
        $path = $p ? FCPATH . 'uploads/bukti/' . $p->bukti_bayar : '';
        if (!$p || !$p->bukti_bayar || !preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png)$/', $p->bukti_bayar) || !is_file($path)) { show_404(); }
        $this->output->set_content_type(pathinfo($path, PATHINFO_EXTENSION) === 'png' ? 'image/png' : 'image/jpeg')->set_output(file_get_contents($path));
    }
}
