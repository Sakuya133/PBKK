<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller dasar. Semua pemeriksaan login dan role dilakukan di sini,
 * controller turunan hanya mendeklarasikan aturannya.
 *
 *   $wajib_login : TRUE jika halaman memerlukan login
 *   $role_default: role yang boleh masuk (kosong = semua role yang login)
 *   $role_aksi   : aturan per method, mis. array('hapus' => array('admin'))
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

    /** Halaman 403 khusus. */
    protected function tolak()
    {
        set_status_header(403);
        echo $this->load->view('errors/403', array('user' => $this->user), TRUE);
        exit;
    }

    /** Membungkus view ke dalam layout (header, sidebar, footer dipakai ulang). */
    protected function render($view, $data = array(), $layout = 'admin')
    {
        $data['user'] = $this->user;
        $data['content'] = $this->load->view($view, $data, TRUE);
        $this->load->view('layouts/' . $layout, $data);
    }
}
