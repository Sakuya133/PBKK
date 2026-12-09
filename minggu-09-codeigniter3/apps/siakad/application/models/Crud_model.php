<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Crud_model extends CI_Model
{
    public $tabel = '';

    public function find($id)
    {
        return $this->db->get_where($this->tabel, array('id' => (int) $id))->row();
    }

    public function ada($kolom, $nilai, $kecuali_id = 0)
    {
        $this->db->where($kolom, $nilai);
        if ($kecuali_id) { $this->db->where('id !=', (int) $kecuali_id); }
        return $this->db->count_all_results($this->tabel) > 0;
    }

    /** @return int id baris */
    public function simpan($data, $id)
    {
        if ($id) {
            $this->db->where('id', (int) $id)->update($this->tabel, $data);
            return (int) $id;
        }
        $this->db->insert($this->tabel, $data);
        return $this->db->insert_id();
    }

    /** Menghapus; FALSE jika ditolak foreign key. */
    public function hapus($id)
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $ok = $this->db->delete($this->tabel, array('id' => (int) $id));
        $this->db->db_debug = $debug;
        return (bool) $ok;
    }
}
