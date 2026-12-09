<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Keranjang belanja di session. Session hanya menyimpan id produk dan qty;
 * harga dan stok selalu dibaca ulang dari database.
 */
class Belanja
{
    private $CI;
    const MAKS_QTY = 99;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    public function data()
    {
        $c = $this->CI->session->userdata('cart');
        return is_array($c) ? $c : array();
    }

    public function jumlah()
    {
        return array_sum($this->data());
    }

    public function tambah($id, $qty)
    {
        $c = $this->data();
        $id = (int) $id;
        $c[$id] = min(self::MAKS_QTY, (isset($c[$id]) ? $c[$id] : 0) + max(1, (int) $qty));
        $this->CI->session->set_userdata('cart', $c);
    }

    public function ubah($id, $qty)
    {
        $c = $this->data();
        $id = (int) $id;
        if (!isset($c[$id])) { return; }
        $qty = (int) $qty;
        if ($qty < 1) { unset($c[$id]); } else { $c[$id] = min(self::MAKS_QTY, $qty); }
        $this->CI->session->set_userdata('cart', $c);
    }

    public function hapus($id)
    {
        $c = $this->data();
        unset($c[(int) $id]);
        $this->CI->session->set_userdata('cart', $c);
    }

    public function kosongkan()
    {
        $this->CI->session->unset_userdata('cart');
    }

    /** Baris keranjang beserta data produk terkini. */
    public function isi()
    {
        $c = $this->data();
        if (!$c) { return array(); }
        $this->CI->load->model('Produk_model');
        $rows = array();
        foreach ($this->CI->Produk_model->by_ids(array_keys($c)) as $p) {
            $qty = $c[$p->id];
            $rows[] = (object) array('produk' => $p, 'qty' => $qty, 'subtotal' => $p->harga * $qty);
        }
        return $rows;
    }
}
