<?php defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model
{
    public function by_username($username)
    {
        return $this->db->get_where('users', array('username' => $username))->row();
    }

    public function find($id)
    {
        return $this->db->get_where('users', array('id' => (int) $id))->row();
    }

    public function semua()
    {
        return $this->db->order_by('role, username')->get('users')->result();
    }

    public function username_ada($username, $kecuali_id = 0)
    {
        $this->db->where('username', $username);
        if ($kecuali_id) {
            $this->db->where('id !=', (int) $kecuali_id);
        }
        return $this->db->count_all_results('users') > 0;
    }

    public function insert($data)
    {
        $this->db->insert('users', $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->where('id', (int) $id)->update('users', $data);
    }

    public function delete($id)
    {
        return $this->db->delete('users', array('id' => (int) $id));
    }

    public function jumlah()
    {
        return $this->db->count_all('users');
    }
}
