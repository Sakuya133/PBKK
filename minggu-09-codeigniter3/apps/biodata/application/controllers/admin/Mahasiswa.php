<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Mahasiswa extends MY_Controller
{
    protected $wajib_login = TRUE;
    protected $role_aksi   = array('hapus' => array('admin'));   // operator tidak boleh hapus

    const PER_HALAMAN = 10;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Mahasiswa_model', 'mhs');
        $this->load->library(array('form_validation', 'pagination', 'foto_upload'));
        $this->config->load('profil');
    }

    /** Daftar + pencarian + pagination. */
    public function index()
    {
        $q = trim((string) $this->input->get('q', TRUE));
        $halaman = max(1, (int) $this->input->get('halaman'));
        $total = $this->mhs->hitung($q);

        $this->pagination->initialize(array(
            'base_url' => site_url('admin/mahasiswa'),
            'total_rows' => $total,
            'per_page' => self::PER_HALAMAN,
            'page_query_string' => TRUE,
            'use_page_numbers' => TRUE,
            'query_string_segment' => 'halaman',
            'reuse_query_string' => TRUE,
            'full_tag_open' => '<ul class="pagination justify-content-center mb-0">',
            'full_tag_close' => '</ul>',
            'num_tag_open' => '<li class="page-item">', 'num_tag_close' => '</li>',
            'cur_tag_open' => '<li class="page-item active"><span class="page-link">', 'cur_tag_close' => '</span></li>',
            'next_tag_open' => '<li class="page-item">', 'next_tag_close' => '</li>',
            'prev_tag_open' => '<li class="page-item">', 'prev_tag_close' => '</li>',
            'first_tag_open' => '<li class="page-item">', 'first_tag_close' => '</li>',
            'last_tag_open' => '<li class="page-item">', 'last_tag_close' => '</li>',
            'attributes' => array('class' => 'page-link'),
            'first_link' => '&laquo;', 'last_link' => '&raquo;',
            'next_link' => '&rsaquo;', 'prev_link' => '&lsaquo;',
        ));

        $this->render('admin/mahasiswa/index', array(
            'title' => 'Data Mahasiswa',
            'rows' => $this->mhs->cari($q, self::PER_HALAMAN, ($halaman - 1) * self::PER_HALAMAN),
            'q' => $q, 'total' => $total, 'mulai' => ($halaman - 1) * self::PER_HALAMAN,
            'pagination' => $this->pagination->create_links(),
        ));
    }

    public function detail($id)
    {
        $this->render('admin/mahasiswa/detail', array(
            'title' => 'Detail Mahasiswa', 'm' => $this->_ambil($id),
        ));
    }

    public function tambah()
    {
        $this->_aturan(0);
        if ($this->form_validation->run()) {
            $foto = $this->foto_upload->simpan('foto');
            if ($this->foto_upload->error === '') {
                $this->mhs->insert($this->_data($foto));
                $this->session->set_flashdata('ok', 'Data mahasiswa berhasil ditambahkan.');
                redirect('admin/mahasiswa');
            }
            $this->session->set_flashdata('err', 'Upload foto gagal: ' . $this->foto_upload->error);
        }
        $this->render('admin/mahasiswa/form', array('title' => 'Tambah Mahasiswa', 'm' => NULL,
            'prodi' => $this->config->item('daftar_prodi')));
    }

    public function edit($id)
    {
        $m = $this->_ambil($id);
        $this->_aturan($m->id);
        if ($this->form_validation->run()) {
            $foto = $this->foto_upload->simpan('foto');
            if ($this->foto_upload->error === '') {
                $data = $this->_data($foto);
                if ($foto === NULL) {
                    unset($data['foto']);                  // foto lama dipertahankan
                }
                $this->mhs->update($m->id, $data);
                if ($foto !== NULL) {
                    $this->foto_upload->hapus($m->foto);   // ganti foto: hapus file lama
                }
                $this->session->set_flashdata('ok', 'Data mahasiswa berhasil diperbarui.');
                redirect('admin/mahasiswa/' . $m->id);
            }
            $this->session->set_flashdata('err', 'Upload foto gagal: ' . $this->foto_upload->error);
        }
        $this->render('admin/mahasiswa/form', array('title' => 'Edit Mahasiswa', 'm' => $m,
            'prodi' => $this->config->item('daftar_prodi')));
    }

    /** Hapus hanya lewat POST dan hanya untuk admin (lihat $role_aksi). */
    public function hapus($id)
    {
        if ($this->input->method() !== 'post') {
            show_error('Metode tidak diizinkan.', 405);
        }
        $m = $this->_ambil($id);
        $this->mhs->delete($m->id);
        $this->foto_upload->hapus($m->foto);
        $this->session->set_flashdata('ok', 'Data ' . $m->nama . ' dihapus.');
        redirect('admin/mahasiswa');
    }

    // ------------------------------------------------------------------
    private function _ambil($id)
    {
        $m = $this->mhs->find($id);
        if (!$m) {
            show_404();
        }
        return $m;
    }

    private function _aturan($id)
    {
        $this->_id_edit = (int) $id;
        $this->form_validation->set_rules('nrp', 'NRP', 'trim|required|numeric|exact_length[10]|callback__nrp_unik');
        $this->form_validation->set_rules('nama', 'Nama', 'trim|required|max_length[100]');
        $this->form_validation->set_rules('prodi', 'Program studi', 'required|in_list[' . implode(',', $this->config->item('daftar_prodi')) . ']');
        $this->form_validation->set_rules('angkatan', 'Angkatan', 'trim|required|integer|greater_than_equal_to[2000]|less_than_equal_to[' . date('Y') . ']');
        $this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email|max_length[100]');
        $this->form_validation->set_rules('no_hp', 'No. HP', 'trim|regex_match[/^[0-9+\- ]{8,20}$/]');
        $this->form_validation->set_rules('alamat', 'Alamat', 'trim|max_length[250]');
        $this->form_validation->set_message('regex_match', '{field} hanya boleh berisi angka, spasi, + atau -, panjang 8 sampai 20.');
    }

    public function _nrp_unik($nrp)
    {
        if ($this->mhs->nrp_ada($nrp, $this->_id_edit)) {
            $this->form_validation->set_message('_nrp_unik', 'NRP sudah terdaftar.');
            return FALSE;
        }
        return TRUE;
    }

    private function _data($foto)
    {
        $d = array(
            'nrp' => $this->input->post('nrp', TRUE), 'nama' => $this->input->post('nama', TRUE),
            'prodi' => $this->input->post('prodi', TRUE), 'angkatan' => (int) $this->input->post('angkatan'),
            'email' => $this->input->post('email', TRUE),
            'no_hp' => $this->input->post('no_hp', TRUE) ?: NULL,
            'alamat' => $this->input->post('alamat', TRUE) ?: NULL,
        );
        $d['foto'] = $foto;
        return $d;
    }
    private $_id_edit = 0;
}
