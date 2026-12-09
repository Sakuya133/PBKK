<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** KRS mahasiswa. Aturan bisnis ada di Krs_model (transaksi DB). */
class Krs extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('mahasiswa');
    private $m;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('Akademik_model' => 'akad', 'Krs_model' => 'krsm'));
        $this->m = $this->akad->mahasiswa_dari_user($this->user['id']);
        if (!$this->m) { $this->tolak(); }
    }

    public function index()
    {
        $periode = $this->akad->periode_aktif();
        if (!$periode) {
            $this->render('mahasiswa/krs_kosong', array('title' => 'KRS'));
            return;
        }
        $krs = $this->krsm->ambil_atau_buat($this->m->id, $periode->id);
        $detail = $this->krsm->detail($krs->id);
        $ada_matkul = array();
        foreach ($detail as $d) { $ada_matkul[$d->kode] = TRUE; }
        $terakhir = $this->akad->ips_terakhir($this->m->id, $periode->id);

        $this->render('mahasiswa/krs', array(
            'title' => 'KRS', 'm' => $this->m, 'periode' => $periode, 'krs' => $krs, 'detail' => $detail,
            'sks' => $this->krsm->total_sks($krs->id), 'batas' => $this->akad->batas_sks($this->m->id, $periode->id),
            'terakhir' => $terakhir, 'kelas' => $this->krsm->kelas_tersedia($periode->id), 'ada_matkul' => $ada_matkul,
            'bisa_ubah' => in_array($krs->status, array('draft', 'ditolak'), TRUE),
        ));
    }

    public function tambah()
    {
        $this->_harus_post();
        list($ok, $teks) = $this->krsm->tambah($this->m->id, (int) $this->input->post('kelas_id'));
        $this->pesan($ok, $teks);
        redirect('krs');
    }

    public function hapus($detail_id)
    {
        $this->_harus_post();
        list($ok, $teks) = $this->krsm->hapus_detail($this->m->id, $detail_id);
        $this->pesan($ok, $teks);
        redirect('krs');
    }

    public function ajukan()
    {
        $this->_harus_post();
        list($ok, $teks) = $this->krsm->ajukan($this->m->id);
        $this->pesan($ok, $teks);
        redirect('krs');
    }

    private function _harus_post()
    {
        if ($this->input->method() !== 'post') { show_error('Metode tidak diizinkan.', 405); }
    }
}
