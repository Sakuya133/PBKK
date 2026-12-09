<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dasar CRUD untuk master data admin. Controller turunan cukup mendefinisikan
 * tabel, field form, dan kolom daftar. Query tetap lewat Crud_model.
 *
 * $fields: nama => array('label'=>, 'type'=>text|number|select|time|password, 'rules'=>, 'options'=>array)
 * $kolom : array(label => nama_kolom_hasil_query)
 */
abstract class Crud_Controller extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('admin');

    protected $tabel  = '';
    protected $judul  = '';
    protected $slug   = '';
    protected $fields = array();
    protected $kolom  = array();
    private $_id_edit = 0;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->model('Crud_model', 'crud');
        $this->crud->tabel = $this->tabel;
        $this->siapkan();
    }

    /** Hook untuk mengisi opsi select dari database. */
    protected function siapkan() {}
    /** Query daftar; boleh di-override untuk JOIN. */
    protected function daftar() { return $this->db->order_by('id')->get($this->tabel)->result(); }
    protected function sebelum_simpan(&$data, $id) {}
    protected function sesudah_simpan($id, $data, $baru) {}
    protected function validasi_ekstra($data, $id) { return ''; }
    protected function sesudah_hapus($baris) {}

    public function index()
    {
        $this->render('crud/index', array(
            'title' => $this->judul, 'judul' => $this->judul, 'slug' => $this->slug,
            'kolom' => $this->kolom, 'rows' => $this->daftar(),
        ));
    }

    public function tambah() { $this->_form(NULL); }

    public function edit($id)
    {
        $row = $this->crud->find($id);
        if (!$row) { show_404(); }
        $this->_form($row);
    }

    public function hapus($id)
    {
        if ($this->input->method() !== 'post') { show_error('Metode tidak diizinkan.', 405); }
        $row = $this->crud->find($id);
        if (!$row) { show_404(); }
        if ($this->crud->hapus($id)) {
            $this->sesudah_hapus($row);
            $this->pesan(TRUE, 'Data berhasil dihapus.');
        } else {
            $this->pesan(FALSE, 'Data tidak dapat dihapus karena masih dipakai data lain.');
        }
        redirect('admin/' . $this->slug);
    }

    private function _form($row)
    {
        $this->_id_edit = $row ? (int) $row->id : 0;
        foreach ($this->fields as $nama => $f) {
            $rules = isset($f['rules']) ? $f['rules'] : 'trim|required';
            $this->form_validation->set_rules($nama, $f['label'], $rules);
        }
        if ($this->form_validation->run()) {
            $data = array();
            foreach ($this->fields as $nama => $f) {
                $v = $this->input->post($nama);
                $data[$nama] = ($v === '' ? NULL : $v);
            }
            $err = $this->validasi_ekstra($data, $this->_id_edit);
            if ($err === '') {
                $this->sebelum_simpan($data, $this->_id_edit);
                $id = $this->crud->simpan($data, $this->_id_edit);
                $this->sesudah_simpan($id, $data, !$row);
                $this->pesan(TRUE, 'Data berhasil disimpan.');
                redirect('admin/' . $this->slug);
            }
            $this->pesan(FALSE, $err);
        }
        $this->render('crud/form', array(
            'title' => ($row ? 'Edit ' : 'Tambah ') . $this->judul, 'judul' => $this->judul,
            'slug' => $this->slug, 'fields' => $this->fields, 'row' => $row,
        ));
    }

    /** Callback validasi: nilai unik pada kolom tertentu (mengabaikan baris yang sedang diedit). */
    public function _unik($nilai, $kolom)
    {
        if ($this->crud->ada($kolom, $nilai, $this->_id_edit)) {
            $this->form_validation->set_message('_unik', '{field} sudah dipakai.');
            return FALSE;
        }
        return TRUE;
    }
}
