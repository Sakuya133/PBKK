<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Mahasiswa_model extends CI_Model
{
    private function _filter($q)
    {
        if ($q !== '') {
            $this->db->group_start()
                ->like('nama', $q)
                ->or_like('nrp', $q)
                ->or_like('prodi', $q)
                ->group_end();
        }
    }

    public function cari($q, $limit, $offset)
    {
        $this->_filter($q);
        return $this->db->order_by('id', 'DESC')->limit($limit, $offset)->get('mahasiswa')->result();
    }

    public function hitung($q = '')
    {
        $this->_filter($q);
        return $this->db->count_all_results('mahasiswa');
    }

    public function find($id)
    {
        return $this->db->get_where('mahasiswa', array('id' => (int) $id))->row();
    }

    public function nrp_ada($nrp, $kecuali_id = 0)
    {
        $this->db->where('nrp', $nrp);
        if ($kecuali_id) {
            $this->db->where('id !=', (int) $kecuali_id);
        }
        return $this->db->count_all_results('mahasiswa') > 0;
    }

    public function insert($data)
    {
        $this->db->insert('mahasiswa', $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->where('id', (int) $id)->update('mahasiswa', $data);
    }

    public function delete($id)
    {
        return $this->db->delete('mahasiswa', array('id' => (int) $id));
    }

    public function per_angkatan()
    {
        return $this->db->select('angkatan, COUNT(*) AS jumlah')
            ->group_by('angkatan')->order_by('angkatan', 'DESC')->get('mahasiswa')->result();
    }

    public function terbaru($n = 5)
    {
        return $this->db->order_by('created_at DESC, id DESC')->limit($n)->get('mahasiswa')->result();
    }
}
