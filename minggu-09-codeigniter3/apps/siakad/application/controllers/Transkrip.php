<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Transkrip seluruh nilai dan IPK, dengan versi cetak (CSS print). */
class Transkrip extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('mahasiswa');

    public function index()
    {
        $this->load->model('Akademik_model', 'akad');
        $m = $this->akad->mahasiswa_dari_user($this->user['id']);
        if (!$m) { $this->tolak(); }
        $rows = $this->db->query("SELECT p.nama AS periode, mk.kode, mk.nama, mk.sks, d.nilai
            FROM krs k JOIN krs_detail d ON d.krs_id = k.id JOIN matkul mk ON mk.id = d.matkul_id JOIN periode p ON p.id = k.periode_id
            WHERE k.mahasiswa_id = ? AND k.status = 'disetujui' AND d.nilai IS NOT NULL ORDER BY p.id, mk.kode", array($m->id))->result();
        $this->render('mahasiswa/transkrip', array('title' => 'Transkrip', 'm' => $m, 'rows' => $rows, 'ipk' => $this->akad->ipk($m->id)));
    }
}
