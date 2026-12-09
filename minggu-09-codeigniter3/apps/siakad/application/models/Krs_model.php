<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Aturan bisnis KRS. Penyimpanan memakai transaksi DB. */
class Krs_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Akademik_model', 'akad');
    }

    /** Mengambil header KRS; dibuat bila belum ada. */
    public function ambil_atau_buat($mhs_id, $periode_id)
    {
        $this->db->query('INSERT IGNORE INTO krs (mahasiswa_id, periode_id, status) VALUES (?, ?, \'draft\')',
            array((int) $mhs_id, (int) $periode_id));
        return $this->db->get_where('krs', array('mahasiswa_id' => (int) $mhs_id, 'periode_id' => (int) $periode_id))->row();
    }

    public function find($krs_id)
    {
        return $this->db->select('k.*, m.nrp, m.nama AS mahasiswa, m.dosen_wali_id, p.nama AS periode')
            ->from('krs k')->join('mahasiswa m', 'm.id = k.mahasiswa_id')->join('periode p', 'p.id = k.periode_id')
            ->where('k.id', (int) $krs_id)->get()->row();
    }

    public function detail($krs_id)
    {
        return $this->db->query('SELECT d.id, d.nilai, ke.id AS kelas_id, ke.nama AS kelas, ke.hari, ke.jam_mulai, ke.jam_selesai, ke.ruang,
                m.kode, m.nama AS matkul, m.sks, ds.nama AS dosen
            FROM krs_detail d
            JOIN kelas ke ON ke.id = d.kelas_id
            JOIN matkul m ON m.id = ke.matkul_id
            JOIN dosen ds ON ds.id = ke.dosen_id
            WHERE d.krs_id = ?
            ORDER BY FIELD(ke.hari,\'Senin\',\'Selasa\',\'Rabu\',\'Kamis\',\'Jumat\',\'Sabtu\'), ke.jam_mulai', array((int) $krs_id))->result();
    }

    public function total_sks($krs_id)
    {
        $r = $this->db->query('SELECT COALESCE(SUM(m.sks),0) AS t FROM krs_detail d JOIN matkul m ON m.id = d.matkul_id WHERE d.krs_id = ?',
            array((int) $krs_id))->row();
        return (int) $r->t;
    }

    /** Daftar kelas periode aktif beserta jumlah peserta. */
    public function kelas_tersedia($periode_id)
    {
        return $this->db->query('SELECT ke.*, m.kode, m.nama AS matkul, m.sks, m.id AS matkul_id, ds.nama AS dosen,
                (SELECT COUNT(*) FROM krs_detail x WHERE x.kelas_id = ke.id) AS terisi
            FROM kelas ke JOIN matkul m ON m.id = ke.matkul_id JOIN dosen ds ON ds.id = ke.dosen_id
            WHERE ke.periode_id = ?
            ORDER BY m.kode, ke.nama', array((int) $periode_id))->result();
    }

    /**
     * Menambah kelas ke KRS dengan semua validasi di dalam satu transaksi.
     * @return array(bool $ok, string $pesan)
     */
    public function tambah($mhs_id, $kelas_id)
    {
        $periode = $this->akad->periode_aktif();
        if (!$periode) {
            return array(FALSE, 'Tidak ada periode akademik aktif.');
        }
        $krs = $this->ambil_atau_buat($mhs_id, $periode->id);

        $this->db->trans_begin();
        // Kunci header KRS (mencegah dua permintaan bersamaan melewati batas SKS)
        $krs = $this->db->query('SELECT * FROM krs WHERE id = ? FOR UPDATE', array($krs->id))->row();
        $hasil = $this->_validasi_dan_simpan($mhs_id, $krs, $periode, (int) $kelas_id);
        if ($hasil[0] && $this->db->trans_status() !== FALSE) {
            $this->db->trans_commit();
        } else {
            $this->db->trans_rollback();
            if ($hasil[0]) { $hasil = array(FALSE, 'Gagal menyimpan KRS.'); }
        }
        return $hasil;
    }

    private function _validasi_dan_simpan($mhs_id, $krs, $periode, $kelas_id)
    {
        if (!in_array($krs->status, array('draft', 'ditolak'), TRUE)) {
            return array(FALSE, 'KRS berstatus ' . $krs->status . ' dan tidak dapat diubah.');
        }
        // Kunci baris kelas agar hitungan kuota konsisten
        $kelas = $this->db->query('SELECT ke.*, m.nama AS matkul, m.sks FROM kelas ke JOIN matkul m ON m.id = ke.matkul_id
            WHERE ke.id = ? FOR UPDATE', array($kelas_id))->row();
        if (!$kelas || (int) $kelas->periode_id !== (int) $periode->id) {
            return array(FALSE, 'Kelas tidak tersedia pada periode aktif.');
        }
        // 1. Mata kuliah yang sama tidak boleh diambil dua kali
        $dobel = $this->db->query('SELECT COUNT(*) AS n FROM krs_detail WHERE krs_id = ? AND matkul_id = ?', array($krs->id, $kelas->matkul_id))->row();
        if ($dobel->n > 0) {
            return array(FALSE, $kelas->matkul . ' sudah ada di KRS Anda.');
        }
        $lulus = $this->db->query('SELECT COUNT(*) AS n FROM krs_detail d JOIN krs k ON k.id = d.krs_id
            WHERE k.mahasiswa_id = ? AND k.status = \'disetujui\' AND d.matkul_id = ? AND d.nilai IN (\'A\',\'AB\',\'B\',\'BC\',\'C\')',
            array($mhs_id, $kelas->matkul_id))->row();
        if ($lulus->n > 0) {
            return array(FALSE, $kelas->matkul . ' sudah pernah Anda lulus.');
        }
        // 2. Kuota
        $terisi = $this->db->query('SELECT COUNT(*) AS n FROM krs_detail WHERE kelas_id = ?', array($kelas_id))->row();
        if ((int) $terisi->n >= (int) $kelas->kuota) {
            return array(FALSE, 'Kuota kelas ' . $kelas->matkul . ' ' . $kelas->nama . ' sudah penuh (' . $kelas->kuota . ' peserta).');
        }
        // 3. Jadwal bentrok: hari sama dan jam beririsan
        $bentrok = $this->db->query('SELECT m.nama, ke.jam_mulai, ke.jam_selesai FROM krs_detail d
            JOIN kelas ke ON ke.id = d.kelas_id JOIN matkul m ON m.id = ke.matkul_id
            WHERE d.krs_id = ? AND ke.hari = ? AND ke.jam_mulai < ? AND ke.jam_selesai > ?',
            array($krs->id, $kelas->hari, $kelas->jam_selesai, $kelas->jam_mulai))->row();
        if ($bentrok) {
            return array(FALSE, 'Jadwal bentrok dengan ' . $bentrok->nama . ' (' . $kelas->hari . ' ' . substr($bentrok->jam_mulai, 0, 5) . '-' . substr($bentrok->jam_selesai, 0, 5) . ').');
        }
        // 4. Batas SKS
        $batas = $this->akad->batas_sks($mhs_id, $periode->id);
        $sks_baru = $this->total_sks($krs->id) + (int) $kelas->sks;
        if ($sks_baru > $batas) {
            $t = $this->akad->ips_terakhir($mhs_id, $periode->id);
            $alasan = ($batas == Akademik_model::BATAS_RENDAH && $t) ? ' (IP semester lalu ' . number_format($t['ip'], 2) . ' di bawah 3,00)' : '';
            return array(FALSE, 'Total SKS menjadi ' . $sks_baru . ', melebihi batas ' . $batas . ' SKS' . $alasan . '.');
        }
        $this->db->insert('krs_detail', array('krs_id' => $krs->id, 'kelas_id' => $kelas_id, 'matkul_id' => $kelas->matkul_id));
        if ($krs->status === 'ditolak') {
            $this->db->where('id', $krs->id)->update('krs', array('status' => 'draft', 'catatan' => NULL));
        }
        return array(TRUE, $kelas->matkul . ' kelas ' . $kelas->nama . ' ditambahkan. Total ' . $sks_baru . ' SKS.');
    }

    public function hapus_detail($mhs_id, $detail_id)
    {
        $d = $this->db->query('SELECT d.id, k.status FROM krs_detail d JOIN krs k ON k.id = d.krs_id
            WHERE d.id = ? AND k.mahasiswa_id = ?', array((int) $detail_id, (int) $mhs_id))->row();
        if (!$d) { return array(FALSE, 'Data KRS tidak ditemukan.'); }
        if (!in_array($d->status, array('draft', 'ditolak'), TRUE)) {
            return array(FALSE, 'KRS berstatus ' . $d->status . ' dan tidak dapat diubah.');
        }
        $this->db->delete('krs_detail', array('id' => $d->id));
        return array(TRUE, 'Mata kuliah dikeluarkan dari KRS.');
    }

    public function ajukan($mhs_id)
    {
        $periode = $this->akad->periode_aktif();
        $krs = $periode ? $this->ambil_atau_buat($mhs_id, $periode->id) : NULL;
        if (!$krs || !in_array($krs->status, array('draft', 'ditolak'), TRUE)) {
            return array(FALSE, 'KRS tidak dapat diajukan pada status saat ini.');
        }
        if ($this->total_sks($krs->id) < 1) {
            return array(FALSE, 'KRS masih kosong.');
        }
        $this->db->where('id', $krs->id)->update('krs', array('status' => 'diajukan', 'diajukan_at' => date('Y-m-d H:i:s'), 'catatan' => NULL));
        return array(TRUE, 'KRS diajukan ke dosen wali.');
    }

    public function putuskan($krs_id, $dosen_id, $setuju, $catatan)
    {
        $krs = $this->find($krs_id);
        if (!$krs || (int) $krs->dosen_wali_id !== (int) $dosen_id) { return array(FALSE, 'KRS tidak ditemukan.'); }
        if ($krs->status !== 'diajukan') { return array(FALSE, 'Hanya KRS berstatus diajukan yang dapat diputuskan.'); }
        $this->db->where('id', $krs->id)->update('krs', array(
            'status' => $setuju ? 'disetujui' : 'ditolak',
            'diputuskan_at' => date('Y-m-d H:i:s'),
            'catatan' => $setuju ? NULL : $catatan,
        ));
        return array(TRUE, 'KRS ' . $krs->mahasiswa . ($setuju ? ' disetujui.' : ' ditolak.'));
    }
}
