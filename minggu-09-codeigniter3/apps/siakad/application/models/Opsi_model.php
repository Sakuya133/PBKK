<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Opsi dropdown dan sinkronisasi akun login untuk dosen/mahasiswa. */
class Opsi_model extends CI_Model
{
    private function _peta($rows, $k, $v)
    {
        $o = array();
        foreach ($rows as $r) { $o[$r->$k] = $r->$v; }
        return $o;
    }

    public function prodi()   { return $this->_peta($this->db->order_by('nama')->get('prodi')->result(), 'id', 'nama'); }
    public function dosen()   { return $this->_peta($this->db->order_by('nama')->get('dosen')->result(), 'id', 'nama'); }
    public function periode() { return $this->_peta($this->db->order_by('id', 'DESC')->get('periode')->result(), 'id', 'nama'); }
    public function matkul()
    {
        return $this->_peta($this->db->query("SELECT id, CONCAT(kode, ' - ', nama) AS t FROM matkul ORDER BY kode")->result(), 'id', 't');
    }

    /**
     * Membuat atau memperbarui akun login. Password awal diambil dari
     * config/siakad.php dan sebaiknya diganti setelah login pertama.
     */
    public function sinkron_akun($tabel, $id, $username, $nama, $role)
    {
        $row = $this->db->get_where($tabel, array('id' => (int) $id))->row();
        if ($row && $row->user_id) {
            $this->db->where('id', $row->user_id)->update('users', array('username' => $username, 'nama' => $nama));
            return;
        }
        $this->config->load('siakad');
        $this->db->insert('users', array(
            'username' => $username, 'nama' => $nama, 'role' => $role,
            'password_hash' => password_hash($this->config->item('password_awal'), PASSWORD_DEFAULT),
        ));
        $this->db->where('id', (int) $id)->update($tabel, array('user_id' => $this->db->insert_id()));
    }

    public function hapus_akun($user_id)
    {
        if ($user_id) { $this->db->delete('users', array('id' => (int) $user_id)); }
    }
}
