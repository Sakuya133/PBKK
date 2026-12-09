<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Kelola user: khusus admin. Operator mendapat halaman 403. */
class Users extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('admin');

    private $_id_edit = 0;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model', 'users');
        $this->load->library('form_validation');
    }

    public function index()
    {
        $this->render('admin/users/index', array('title' => 'Kelola User', 'rows' => $this->users->semua()));
    }

    public function tambah()
    {
        $this->_aturan(0, TRUE);
        if ($this->form_validation->run()) {
            $this->users->insert(array(
                'username' => $this->input->post('username', TRUE),
                'nama' => $this->input->post('nama', TRUE),
                'role' => $this->input->post('role'),
                'password_hash' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
            ));
            $this->session->set_flashdata('ok', 'User berhasil ditambahkan.');
            redirect('admin/users');
        }
        $this->render('admin/users/form', array('title' => 'Tambah User', 'u' => NULL));
    }

    public function edit($id)
    {
        $u = $this->_ambil($id);
        $this->_aturan($u->id, FALSE);
        if ($this->form_validation->run()) {
            $data = array(
                'username' => $this->input->post('username', TRUE),
                'nama' => $this->input->post('nama', TRUE),
                'role' => $this->input->post('role'),
            );
            if ($this->input->post('password') !== '') {
                $data['password_hash'] = password_hash($this->input->post('password'), PASSWORD_DEFAULT);
            }
            $this->users->update($u->id, $data);
            $this->session->set_flashdata('ok', 'User berhasil diperbarui.');
            redirect('admin/users');
        }
        $this->render('admin/users/form', array('title' => 'Edit User', 'u' => $u));
    }

    public function hapus($id)
    {
        if ($this->input->method() !== 'post') {
            show_error('Metode tidak diizinkan.', 405);
        }
        $u = $this->_ambil($id);
        if ((int) $u->id === (int) $this->user['id']) {
            $this->session->set_flashdata('err', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        } else {
            $this->users->delete($u->id);
            $this->session->set_flashdata('ok', 'User ' . $u->username . ' dihapus.');
        }
        redirect('admin/users');
    }

    private function _ambil($id)
    {
        $u = $this->users->find($id);
        if (!$u) {
            show_404();
        }
        return $u;
    }

    private function _aturan($id, $password_wajib)
    {
        $this->_id_edit = (int) $id;
        $this->form_validation->set_rules('username', 'Username', 'trim|required|alpha_dash|min_length[3]|max_length[50]|callback__username_unik');
        $this->form_validation->set_rules('nama', 'Nama', 'trim|required|max_length[100]');
        $this->form_validation->set_rules('role', 'Role', 'required|in_list[admin,operator]');
        $this->form_validation->set_rules('password', 'Password', ($password_wajib ? 'required|' : '') . 'min_length[8]');
        $this->form_validation->set_rules('password2', 'Konfirmasi password', 'matches[password]');
    }

    public function _username_unik($username)
    {
        if ($this->users->username_ada($username, $this->_id_edit)) {
            $this->form_validation->set_message('_username_unik', 'Username sudah dipakai.');
            return FALSE;
        }
        return TRUE;
    }
}
