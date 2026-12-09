<?php defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model
{
    public function by_email($email) { return $this->db->get_where('users', array('email' => $email))->row(); }
    public function find($id) { return $this->db->get_where('users', array('id' => (int) $id))->row(); }
    public function insert($d) { $this->db->insert('users', $d); return $this->db->insert_id(); }
}
