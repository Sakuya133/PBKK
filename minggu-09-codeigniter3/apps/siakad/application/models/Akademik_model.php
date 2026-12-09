<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Perhitungan akademik: periode aktif, IP semester, IPK, dan batas SKS. */
class Akademik_model extends CI_Model
{
    /** Bobot nilai huruf. Nilai kosong (NULL) tidak ikut dihitung. */
    const BOBOT = "CASE d.nilai WHEN 'A' THEN 4 WHEN 'AB' THEN 3.5 WHEN 'B' THEN 3 WHEN 'BC' THEN 2.5 WHEN 'C' THEN 2 WHEN 'D' THEN 1 WHEN 'E' THEN 0 END";
    const BATAS_NORMAL = 24;
    const BATAS_RENDAH = 20;     // jika IP semester lalu < 3,00

    public static $bobot_huruf = array('A' => 4, 'AB' => 3.5, 'B' => 3, 'BC' => 2.5, 'C' => 2, 'D' => 1, 'E' => 0);

    public function periode_aktif()
    {
        return $this->db->get_where('periode', array('aktif' => 1))->row();
    }

    /** IP semester untuk satu periode, atau NULL bila belum ada nilai. */
    public function ips($mhs_id, $periode_id)
    {
        return $this->_hitung($mhs_id, $periode_id);
    }

    /** IPK (kumulatif) berbobot SKS. */
    public function ipk($mhs_id)
    {
        return $this->_hitung($mhs_id, NULL);
    }

    /** @return array('ip'=>float|null, 'sks'=>int) */
    private function _hitung($mhs_id, $periode_id)
    {
        $sql = 'SELECT SUM((' . self::BOBOT . ') * m.sks) AS poin, SUM(m.sks) AS sks
                FROM krs k
                JOIN krs_detail d ON d.krs_id = k.id
                JOIN matkul m ON m.id = d.matkul_id
                WHERE k.mahasiswa_id = ? AND k.status = \'disetujui\' AND d.nilai IS NOT NULL';
        $par = array((int) $mhs_id);
        if ($periode_id !== NULL) {
            $sql .= ' AND k.periode_id = ?';
            $par[] = (int) $periode_id;
        }
        $r = $this->db->query($sql, $par)->row();
        $sks = (int) $r->sks;
        return array('ip' => $sks > 0 ? round($r->poin / $sks, 2) : NULL, 'sks' => $sks);
    }

    /** Periode sebelum periode aktif yang sudah punya nilai, untuk menentukan batas SKS. */
    public function ips_terakhir($mhs_id, $periode_aktif_id)
    {
        $prev = $this->db->where('id <', (int) $periode_aktif_id)->order_by('id', 'DESC')->get('periode')->result();
        foreach ($prev as $p) {
            $h = $this->ips($mhs_id, $p->id);
            if ($h['ip'] !== NULL) {
                return array('ip' => $h['ip'], 'periode' => $p);
            }
        }
        return NULL;
    }

    /** 24 SKS, atau 20 SKS bila IP semester lalu di bawah 3,00. */
    public function batas_sks($mhs_id, $periode_aktif_id)
    {
        $t = $this->ips_terakhir($mhs_id, $periode_aktif_id);
        return ($t && $t['ip'] < 3.00) ? self::BATAS_RENDAH : self::BATAS_NORMAL;
    }

    public function mahasiswa_dari_user($user_id)
    {
        return $this->db->select('m.*, p.nama AS prodi, d.nama AS wali')
            ->from('mahasiswa m')->join('prodi p', 'p.id = m.prodi_id')
            ->join('dosen d', 'd.id = m.dosen_wali_id', 'left')
            ->where('m.user_id', (int) $user_id)->get()->row();
    }

    public function dosen_dari_user($user_id)
    {
        return $this->db->get_where('dosen', array('user_id' => (int) $user_id))->row();
    }
}
