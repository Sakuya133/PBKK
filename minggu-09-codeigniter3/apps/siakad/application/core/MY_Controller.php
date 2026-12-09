<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller dasar SIAKAD. Pemeriksaan login dan role ada di sini:
 *   $wajib_login, $role_default, $role_aksi (lihat aplikasi biodata).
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
        $this->user = $this->session->userdata('user');
        if ($this->wajib_login) {
            $this->_gerbang();
        }
    }

    private function _gerbang()
    {
        if (!$this->user) {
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

    protected function render($view, $data = array(), $layout = 'admin')
    {
        $data['user'] = $this->user;
        $data['content'] = $this->load->view($view, $data, TRUE);
        $this->load->view('layouts/' . $layout, $data);
    }

    protected function pesan($ok, $teks)
    {
        $this->session->set_flashdata($ok ? 'ok' : 'err', $teks);
    }
}

require_once APPPATH . 'core/Crud_Controller.php';
