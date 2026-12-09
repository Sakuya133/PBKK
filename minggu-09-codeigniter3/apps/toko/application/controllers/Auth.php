<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->model('User_model', 'users');
    }

    public function login()
    {
        if ($this->user) { redirect($this->user['role'] === 'admin' ? 'admin' : ''); }
        $this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email');
        $this->form_validation->set_rules('password', 'Password', 'required');
        if ($this->form_validation->run()) {
            $u = $this->users->by_email($this->input->post('email', TRUE));
            if ($u && password_verify($this->input->post('password'), $u->password_hash)) {
                $this->_masuk($u);
                $next = (string) $this->session->userdata('next');
                $this->session->unset_userdata('next');
                // Hanya jalur internal yang dipakai untuk kembali
                if ($u->role === 'admin') { redirect('admin'); }
                redirect(preg_match('#^[a-z0-9/_\-]*$#i', $next) ? $next : '');
            }
            $this->session->set_flashdata('err', 'Email atau password salah.');
            redirect('login');
        }
        $this->render('auth/login', array('title' => 'Masuk'));
    }

    public function register()
    {
        if ($this->user) { redirect(''); }
        $this->form_validation->set_rules('nama', 'Nama', 'trim|required|max_length[100]');
        $this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email|max_length[100]|is_unique[users.email]',
            array('is_unique' => 'Email sudah terdaftar.'));
        $this->form_validation->set_rules('password', 'Password', 'required|min_length[8]');
        $this->form_validation->set_rules('password2', 'Konfirmasi password', 'required|matches[password]');
        $this->form_validation->set_rules('telp', 'No. telepon', 'trim|regex_match[/^[0-9+\- ]{8,20}$/]');
        if ($this->form_validation->run()) {
            $id = $this->users->insert(array(
                'nama' => $this->input->post('nama', TRUE), 'email' => $this->input->post('email', TRUE),
                'password_hash' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
                'role' => 'pelanggan', 'telp' => $this->input->post('telp', TRUE) ?: NULL,
            ));
            $this->_masuk($this->users->find($id));
            $this->session->set_flashdata('ok', 'Akun berhasil dibuat. Selamat berbelanja.');
            redirect('');
        }
        $this->render('auth/register', array('title' => 'Daftar'));
    }

    public function logout()
    {
        $this->harus_post();
        $this->session->sess_destroy();
        redirect('');
    }

    private function _masuk($u)
    {
        $cart = $this->session->userdata('cart');               // keranjang tamu ikut terbawa
        $this->session->sess_regenerate(TRUE);                  // cegah session fixation
        $this->session->set_userdata('user', array('id' => (int) $u->id, 'nama' => $u->nama, 'email' => $u->email, 'role' => $u->role));
        if ($cart) { $this->session->set_userdata('cart', $cart); }
    }
}
