<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Kategori_model extends CI_Model
{
    public function semua()
    {
        return $this->db->query('SELECT k.*, (SELECT COUNT(*) FROM produk p WHERE p.kategori_id = k.id) AS jumlah FROM kategori k ORDER BY k.nama')->result();
    }

    public function find($id) { return $this->db->get_where('kategori', array('id' => (int) $id))->row(); }

    public function slug_unik($nama, $kecuali_id = 0)
    {
        $dasar = url_title($nama, '-', TRUE) ?: 'kategori';
        $slug = $dasar; $i = 2;
        while (TRUE) {
            $this->db->where('slug', $slug);
            if ($kecuali_id) { $this->db->where('id !=', (int) $kecuali_id); }
            if ($this->db->count_all_results('kategori') === 0) { return $slug; }
            $slug = $dasar . '-' . $i++;
        }
    }

    public function simpan($data, $id = 0)
    {
        if ($id) { return $this->db->where('id', (int) $id)->update('kategori', $data); }
        return $this->db->insert('kategori', $data);
    }

    public function jumlah_produk($id) { return $this->db->where('kategori_id', (int) $id)->count_all_results('produk'); }
    public function hapus($id) { return $this->db->delete('kategori', array('id' => (int) $id)); }
}
