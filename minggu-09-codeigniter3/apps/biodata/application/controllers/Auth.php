<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->model('User_model');
    }

    public function login()
    {
        if ($this->user) {
            redirect('admin');
        }
        $this->form_validation->set_rules('username', 'Username', 'trim|required');
        $this->form_validation->set_rules('password', 'Password', 'required');

        if ($this->form_validation->run()) {
            $u = $this->User_model->by_username($this->input->post('username', TRUE));
            if ($u && password_verify($this->input->post('password'), $u->password_hash)) {
                $this->session->sess_regenerate(TRUE);   // cegah session fixation
                $this->session->set_userdata('user', array(
                    'id' => (int) $u->id, 'username' => $u->username,
                    'nama' => $u->nama, 'role' => $u->role,
                ));
                $this->session->set_flashdata('ok', 'Selamat datang, ' . $u->nama . '.');
                redirect('admin');
            }
            $this->session->set_flashdata('err', 'Username atau password salah.');
            redirect('login');
        }
        $this->load->view('auth/login', array('title' => 'Login'));
    }

    /** Logout hanya lewat POST (dilindungi token CSRF). */
    public function logout()
    {
        if ($this->input->method() !== 'post') {
            show_error('Metode tidak diizinkan.', 405);
        }
        $this->session->sess_destroy();
        redirect('login');
    }
}
