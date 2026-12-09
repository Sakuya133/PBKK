<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Kartu Hasil Studi: nilai, IP semester, dan IPK. */
class Khs extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('mahasiswa');

    public function index()
    {
        $this->load->model('Akademik_model', 'akad');
        $m = $this->akad->mahasiswa_dari_user($this->user['id']);
        if (!$m) { $this->tolak(); }

        // Hanya periode yang punya KRS disetujui yang ditampilkan
        $periode = $this->db->query("SELECT DISTINCT p.* FROM periode p JOIN krs k ON k.periode_id = p.id
            WHERE k.mahasiswa_id = ? AND k.status = 'disetujui' ORDER BY p.id DESC", array($m->id))->result();
        $pilih = (int) $this->input->get('periode');
        $terpilih = NULL;
        foreach ($periode as $p) {
            if ($pilih ? ($p->id == $pilih) : ($this->akad->ips($m->id, $p->id)['ip'] !== NULL)) { $terpilih = $p; break; }
        }
        if (!$terpilih && $periode) { $terpilih = $periode[0]; }
        $rows = $terpilih ? $this->_nilai($m->id, $terpilih->id) : array();
        $this->render('mahasiswa/khs', array(
            'title' => 'KHS', 'm' => $m, 'periode' => $periode, 'terpilih' => $terpilih, 'rows' => $rows,
            'ips' => $terpilih ? $this->akad->ips($m->id, $terpilih->id) : array('ip' => NULL, 'sks' => 0),
            'ipk' => $this->akad->ipk($m->id),
        ));
    }

    private function _nilai($mhs_id, $periode_id)
    {
        return $this->db->query("SELECT m.kode, m.nama, m.sks, d.nilai FROM krs k JOIN krs_detail d ON d.krs_id = k.id
            JOIN matkul m ON m.id = d.matkul_id WHERE k.mahasiswa_id = ? AND k.periode_id = ? AND k.status = 'disetujui' ORDER BY m.kode",
            array($mhs_id, $periode_id))->result();
    }
}
