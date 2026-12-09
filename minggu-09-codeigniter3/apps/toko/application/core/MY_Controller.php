<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller dasar Kios Komponen. Login dan role diperiksa di sini.
 * Halaman publik tetap boleh dibuka tanpa login ($wajib_login = FALSE).
 */
class MY_Controller extends CI_Controller
{
    protected $wajib_login  = FALSE;
    protected $role_default = array();
    protected $role_aksi    = array();
    protected $user         = NULL;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('belanja');
        $this->config->load('toko');
        $this->user = $this->session->userdata('user');
        if ($this->wajib_login) {
            $this->_gerbang();
        }
    }

    private function _gerbang()
    {
        if (!$this->user) {
            if ($this->input->method() === 'get') {
                $this->session->set_userdata('next', uri_string());   // kembali ke halaman ini setelah login
            }
            $this->session->set_flashdata('err', 'Silakan login terlebih dahulu.');
            redirect('login');
        }
        $aksi = $this->router->fetch_method();
        $role = isset($this->role_aksi[$aksi]) ? $this->role_aksi[$aksi] : $this->role_default;
        if ($role && !in_array($this->user['role'], $role, TRUE)) {
            $this->tolak();
        }
    }

    protected function tolak()
    {
        set_status_header(403);
        echo $this->load->view('errors/403', array('user' => $this->user), TRUE);
        exit;
    }

    protected function harus_post()
    {
        if ($this->input->method() !== 'post') {
            show_error('Metode tidak diizinkan.', 405);
        }
    }

    protected function render($view, $data = array(), $layout = 'public')
    {
        $data['user'] = $this->user;
        $data['cart_count'] = $this->belanja->jumlah();
        $data['kategori_menu'] = $layout === 'public' ? $this->db->order_by('nama')->get('kategori')->result() : array();
        $data['content'] = $this->load->view($view, $data, TRUE);
        $this->load->view('layouts/' . $layout, $data);
    }
}
