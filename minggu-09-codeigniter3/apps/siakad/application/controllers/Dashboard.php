<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Dashboard berbeda untuk setiap role. */
class Dashboard extends MY_Controller
{
    protected $wajib_login = TRUE;

    public function index()
    {
        $this->load->model('Akademik_model', 'akad');
        $periode = $this->akad->periode_aktif();
        $pid = $periode ? (int) $periode->id : 0;
        $data = array('title' => 'Dashboard', 'periode' => $periode);

        switch ($this->user['role']) {
            case 'admin':
                $data['stat'] = array(
                    array('Mahasiswa', $this->db->count_all('mahasiswa'), 'user-graduate'),
                    array('Dosen', $this->db->count_all('dosen'), 'chalkboard-teacher'),
                    array('Mata Kuliah', $this->db->count_all('matkul'), 'book'),
                    array('Kelas Periode Aktif', $this->db->where('periode_id', $pid)->count_all_results('kelas'), 'door-open'),
                );
                $data['krs_status'] = $this->db->query('SELECT status, COUNT(*) AS n FROM krs WHERE periode_id = ? GROUP BY status', array($pid))->result();
                $view = 'dashboard/admin';
                break;
            case 'dosen':
                $d = $this->akad->dosen_dari_user($this->user['id']);
                $data['stat'] = array(
                    array('Kelas Diampu', $this->db->where(array('dosen_id' => $d->id, 'periode_id' => $pid))->count_all_results('kelas'), 'door-open'),
                    array('Mahasiswa Wali', $this->db->where('dosen_wali_id', $d->id)->count_all_results('mahasiswa'), 'users'),
                    array('KRS Menunggu', $this->db->query('SELECT COUNT(*) AS n FROM krs k JOIN mahasiswa m ON m.id = k.mahasiswa_id
                        WHERE m.dosen_wali_id = ? AND k.periode_id = ? AND k.status = \'diajukan\'', array($d->id, $pid))->row()->n, 'inbox'),
                );
                $view = 'dashboard/dosen';
                break;
            default:
                $this->load->model('Krs_model', 'krsm');
                $m = $this->akad->mahasiswa_dari_user($this->user['id']);
                $krs = $pid ? $this->krsm->ambil_atau_buat($m->id, $pid) : NULL;
                $ipk = $this->akad->ipk($m->id);
                $data['m'] = $m; $data['krs'] = $krs;
                $data['stat'] = array(
                    array('SKS di KRS', $krs ? $this->krsm->total_sks($krs->id) : 0, 'book'),
                    array('Batas SKS', $pid ? $this->akad->batas_sks($m->id, $pid) : '-', 'balance-scale'),
                    array('IPK', $ipk['ip'] === NULL ? '-' : number_format($ipk['ip'], 2), 'award'),
                    array('SKS Lulus Dinilai', $ipk['sks'], 'check-circle'),
                );
                $view = 'dashboard/mahasiswa';
        }
        $this->render($view, $data);
    }
}
