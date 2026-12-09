<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Produk_model extends CI_Model
{
    private function _filter($f)
    {
        $this->db->from('produk p')->join('kategori k', 'k.id = p.kategori_id');
        if (empty($f['semua'])) { $this->db->where('p.aktif', 1); }
        if (!empty($f['kategori'])) { $this->db->where('k.slug', $f['kategori']); }
        if (!empty($f['q'])) {
            $this->db->group_start()->like('p.nama', $f['q'])->or_like('p.deskripsi', $f['q'])->group_end();
        }
    }

    public function cari($f, $limit, $offset)
    {
        $this->_filter($f);
        $urut = array('harga_asc' => 'p.harga ASC', 'harga_desc' => 'p.harga DESC', 'nama' => 'p.nama ASC');
        $this->db->select('p.*, k.nama AS kategori, k.slug AS kategori_slug');
        $this->db->order_by(isset($urut[$f['urut']]) ? $urut[$f['urut']] : 'p.id DESC');
        return $this->db->limit($limit, $offset)->get()->result();
    }

    public function hitung($f)
    {
        $this->_filter($f);
        return $this->db->count_all_results();
    }

    public function by_slug($slug)
    {
        return $this->db->select('p.*, k.nama AS kategori, k.slug AS kategori_slug')->from('produk p')->join('kategori k', 'k.id = p.kategori_id')
            ->where('p.slug', $slug)->where('p.aktif', 1)->get()->row();
    }

    public function find($id)
    {
        return $this->db->get_where('produk', array('id' => (int) $id))->row();
    }

    public function by_ids($ids)
    {
        return $this->db->where_in('id', array_map('intval', $ids))->get('produk')->result();
    }

    public function slug_unik($nama, $kecuali_id = 0)
    {
        $dasar = url_title($nama, '-', TRUE) ?: 'produk';
        $slug = $dasar; $i = 2;
        while (TRUE) {
            $this->db->where('slug', $slug);
            if ($kecuali_id) { $this->db->where('id !=', (int) $kecuali_id); }
            if ($this->db->count_all_results('produk') === 0) { return $slug; }
            $slug = $dasar . '-' . $i++;
        }
    }

    public function simpan($data, $id = 0)
    {
        if ($id) { $this->db->where('id', (int) $id)->update('produk', $data); return (int) $id; }
        $this->db->insert('produk', $data);
        return $this->db->insert_id();
    }

    public function dipesan($id)
    {
        return $this->db->where('produk_id', (int) $id)->count_all_results('pesanan_item') > 0;
    }

    public function hapus($id) { return $this->db->delete('produk', array('id' => (int) $id)); }

    public function stok_menipis($batas = 5)
    {
        return $this->db->where('stok <=', $batas)->where('aktif', 1)->order_by('stok')->limit(6)->get('produk')->result();
    }
}
