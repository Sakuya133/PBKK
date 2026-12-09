<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
    }

    public function login()
    {
        if ($this->user) { redirect(''); }
        $this->form_validation->set_rules('username', 'Username', 'trim|required');
        $this->form_validation->set_rules('password', 'Password', 'required');
        if ($this->form_validation->run()) {
            $u = $this->db->get_where('users', array('username' => $this->input->post('username', TRUE)))->row();
            if ($u && password_verify($this->input->post('password'), $u->password_hash)) {
                $this->session->sess_regenerate(TRUE);
                $this->session->set_userdata('user', array(
                    'id' => (int) $u->id, 'username' => $u->username, 'nama' => $u->nama, 'role' => $u->role,
                ));
                redirect('');
            }
            $this->pesan(FALSE, 'Username atau password salah.');
            redirect('login');
        }
        $this->load->view('auth/login', array('title' => 'Login'));
    }

    public function logout()
    {
        if ($this->input->method() !== 'post') { show_error('Metode tidak diizinkan.', 405); }
        $this->session->sess_destroy();
        redirect('login');
    }
}
