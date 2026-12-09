<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Dosen wali: meninjau dan memutuskan KRS mahasiswa bimbingan. */
class Perwalian extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('dosen');
    private $d;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('Akademik_model' => 'akad', 'Krs_model' => 'krsm'));
        $this->d = $this->akad->dosen_dari_user($this->user['id']);
        if (!$this->d) { $this->tolak(); }
    }

    public function index()
    {
        $p = $this->akad->periode_aktif();
        $rows = $this->db->query("SELECT m.id AS mhs_id, m.nrp, m.nama, k.id AS krs_id, COALESCE(k.status, 'belum') AS status,
                (SELECT COALESCE(SUM(mk.sks),0) FROM krs_detail x JOIN matkul mk ON mk.id = x.matkul_id WHERE x.krs_id = k.id) AS sks
            FROM mahasiswa m LEFT JOIN krs k ON k.mahasiswa_id = m.id AND k.periode_id = ?
            WHERE m.dosen_wali_id = ? ORDER BY m.nrp", array($p ? $p->id : 0, $this->d->id))->result();
        $this->render('dosen/perwalian', array('title' => 'Perwalian', 'rows' => $rows, 'periode' => $p));
    }

    public function lihat($krs_id)
    {
        $krs = $this->_krs($krs_id);
        $this->render('dosen/krs_detail', array(
            'title' => 'KRS Mahasiswa Wali', 'krs' => $krs, 'detail' => $this->krsm->detail($krs->id),
            'sks' => $this->krsm->total_sks($krs->id),
        ));
    }

    public function putuskan($krs_id, $aksi)
    {
        if ($this->input->method() !== 'post') { show_error('Metode tidak diizinkan.', 405); }
        $krs = $this->_krs($krs_id);
        $catatan = trim((string) $this->input->post('catatan', TRUE));
        if ($aksi === 'tolak' && $catatan === '') {
            $this->pesan(FALSE, 'Isi catatan alasan penolakan.');
            redirect('perwalian/' . $krs->id);
        }
        list($ok, $teks) = $this->krsm->putuskan($krs->id, $this->d->id, $aksi === 'setujui', $catatan);
        $this->pesan($ok, $teks);
        redirect('perwalian');
    }

    private function _krs($id)
    {
        $krs = $this->krsm->find($id);
        if (!$krs) { show_404(); }
        if ((int) $krs->dosen_wali_id !== (int) $this->d->id) { $this->tolak(); }   // bukan mahasiswa wali dosen ini
        return $krs;
    }
}
