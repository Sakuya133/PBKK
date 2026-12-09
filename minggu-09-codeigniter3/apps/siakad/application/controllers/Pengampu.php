<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Dosen: kelas yang diampu, peserta, dan input nilai. */
class Pengampu extends MY_Controller
{
    protected $wajib_login  = TRUE;
    protected $role_default = array('dosen');
    private $d;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Akademik_model', 'akad');
        $this->d = $this->akad->dosen_dari_user($this->user['id']);
        if (!$this->d) { $this->tolak(); }
    }

    public function index()
    {
        $p = $this->akad->periode_aktif();
        $rows = $this->db->query("SELECT ke.*, m.kode, m.nama AS matkul, m.sks,
                (SELECT COUNT(*) FROM krs_detail x JOIN krs k ON k.id = x.krs_id WHERE x.kelas_id = ke.id AND k.status = 'disetujui') AS peserta
            FROM kelas ke JOIN matkul m ON m.id = ke.matkul_id
            WHERE ke.dosen_id = ? AND ke.periode_id = ? ORDER BY FIELD(ke.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), ke.jam_mulai",
            array($this->d->id, $p ? $p->id : 0))->result();
        $this->render('dosen/kelas', array('title' => 'Kelas Saya', 'rows' => $rows, 'periode' => $p));
    }

    public function peserta($kelas_id)
    {
        $kelas = $this->_kelas($kelas_id);
        $rows = $this->db->query("SELECT d.id, d.nilai, m.nrp, m.nama FROM krs_detail d JOIN krs k ON k.id = d.krs_id
            JOIN mahasiswa m ON m.id = k.mahasiswa_id WHERE d.kelas_id = ? AND k.status = 'disetujui' ORDER BY m.nrp", array($kelas->id))->result();
        $this->render('dosen/peserta', array('title' => 'Peserta Kelas', 'kelas' => $kelas, 'rows' => $rows,
            'huruf' => array_keys(Akademik_model::$bobot_huruf)));
    }

    public function simpan_nilai($kelas_id)
    {
        if ($this->input->method() !== 'post') { show_error('Metode tidak diizinkan.', 405); }
        $kelas = $this->_kelas($kelas_id);
        $nilai = (array) $this->input->post('nilai');
        $sah = array_keys(Akademik_model::$bobot_huruf);
        $n = 0;
        $this->db->trans_start();
        foreach ($nilai as $detail_id => $huruf) {
            if ($huruf !== '' && !in_array($huruf, $sah, TRUE)) { continue; }
            // Hanya peserta kelas ini dengan KRS disetujui yang boleh dinilai
            $ok = $this->db->query("SELECT d.id FROM krs_detail d JOIN krs k ON k.id = d.krs_id
                WHERE d.id = ? AND d.kelas_id = ? AND k.status = 'disetujui'", array((int) $detail_id, $kelas->id))->row();
            if ($ok) {
                $this->db->where('id', $ok->id)->update('krs_detail', array('nilai' => $huruf === '' ? NULL : $huruf));
                $n++;
            }
        }
        $this->db->trans_complete();
        $this->pesan(TRUE, 'Nilai ' . $n . ' mahasiswa disimpan.');
        redirect('kelas-saya/' . $kelas->id);
    }

    private function _kelas($id)
    {
        $kelas = $this->db->query('SELECT ke.*, m.kode, m.nama AS matkul, m.sks FROM kelas ke JOIN matkul m ON m.id = ke.matkul_id WHERE ke.id = ?', array((int) $id))->row();
        if (!$kelas) { show_404(); }
        if ((int) $kelas->dosen_id !== (int) $this->d->id) { $this->tolak(); }   // bukan kelas milik dosen ini
        return $kelas;
    }
}
