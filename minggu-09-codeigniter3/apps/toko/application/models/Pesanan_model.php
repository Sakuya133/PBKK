<?php defined('BASEPATH') OR exit('No direct script access allowed');

/** Checkout, perubahan status, dan laporan. Operasi stok memakai transaksi DB. */
class Pesanan_model extends CI_Model
{
    /**
     * Membuat pesanan dari isi keranjang (id => qty).
     * Stok dan harga dibaca ulang dari database di dalam transaksi; data keranjang tidak dipercaya.
     * @return array(bool $ok, string $pesan_atau_id)
     */
    public function buat($user_id, $cart, $form)
    {
        $kurir = $this->config->item('kurir');
        if (!$cart) { return array(FALSE, 'Keranjang kosong.'); }
        if (!isset($kurir[$form['kurir']])) { return array(FALSE, 'Kurir tidak valid.'); }
        $ids = array_map('intval', array_keys($cart));
        sort($ids);                                   // urutan kunci tetap agar tidak deadlock

        $this->db->trans_begin();
        $produk = $this->db->query('SELECT * FROM produk WHERE id IN (' . implode(',', $ids) . ') ORDER BY id FOR UPDATE')->result();
        $peta = array();
        foreach ($produk as $p) { $peta[$p->id] = $p; }

        $subtotal = 0; $baris = array();
        foreach ($ids as $id) {
            $qty = (int) $cart[$id];
            if (!isset($peta[$id]) || !$peta[$id]->aktif) {
                $this->db->trans_rollback();
                return array(FALSE, 'Salah satu produk sudah tidak tersedia.');
            }
            $p = $peta[$id];
            if ($qty < 1 || $qty > (int) $p->stok) {
                $this->db->trans_rollback();
                return array(FALSE, 'Stok ' . $p->nama . ' tidak mencukupi. Diminta ' . $qty . ', tersisa ' . (int) $p->stok . '.');
            }
            $baris[] = array($p, $qty);
            $subtotal += $p->harga * $qty;
        }
        $ongkir = (int) $kurir[$form['kurir']];
        $this->db->insert('pesanan', array(
            'kode' => 'INV-' . date('Ymd') . '-' . random_int(1000, 9999) . substr((string) microtime(TRUE), -2),
            'user_id' => (int) $user_id, 'status' => 'Menunggu Pembayaran',
            'nama_penerima' => $form['nama_penerima'], 'telp' => $form['telp'], 'alamat' => $form['alamat'],
            'kurir' => $form['kurir'], 'ongkir' => $ongkir, 'metode_bayar' => $form['metode_bayar'],
            'subtotal' => $subtotal, 'total' => $subtotal + $ongkir,
        ));
        $pesanan_id = $this->db->insert_id();
        foreach ($baris as $b) {
            list($p, $qty) = $b;
            // Harga disalin ke item pesanan (snapshot)
            $this->db->insert('pesanan_item', array(
                'pesanan_id' => $pesanan_id, 'produk_id' => $p->id, 'nama_produk' => $p->nama,
                'harga' => $p->harga, 'qty' => $qty, 'subtotal' => $p->harga * $qty,
            ));
            $this->db->query('UPDATE produk SET stok = stok - ? WHERE id = ?', array($qty, $p->id));
        }
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return array(FALSE, 'Pesanan gagal disimpan. Coba lagi.');
        }
        $this->db->trans_commit();
        return array(TRUE, $pesanan_id);
    }

    public function find($id)
    {
        return $this->db->select('p.*, u.nama AS pelanggan, u.email')->from('pesanan p')->join('users u', 'u.id = p.user_id')
            ->where('p.id', (int) $id)->get()->row();
    }

    public function items($pesanan_id)
    {
        return $this->db->get_where('pesanan_item', array('pesanan_id' => (int) $pesanan_id))->result();
    }

    public function milik_user($user_id)
    {
        return $this->db->order_by('id', 'DESC')->get_where('pesanan', array('user_id' => (int) $user_id))->result();
    }

    public function semua($status = '')
    {
        $this->db->select('p.*, u.nama AS pelanggan')->from('pesanan p')->join('users u', 'u.id = p.user_id');
        if ($status !== '') { $this->db->where('p.status', $status); }
        return $this->db->order_by('p.id', 'DESC')->get()->result();
    }

    public function set_bukti($id, $berkas)
    {
        return $this->db->where('id', (int) $id)->update('pesanan', array('bukti_bayar' => $berkas, 'updated_at' => date('Y-m-d H:i:s')));
    }

    /**
     * Mengubah status sesuai alur. Pembatalan mengembalikan stok.
     * @return array(bool, string)
     */
    public function ubah_status($id, $ke, $resi = '')
    {
        $alur = $this->config->item('alur_status');
        $this->db->trans_begin();
        $p = $this->db->query('SELECT * FROM pesanan WHERE id = ? FOR UPDATE', array((int) $id))->row();
        if (!$p) { $this->db->trans_rollback(); return array(FALSE, 'Pesanan tidak ditemukan.'); }
        if (!isset($alur[$p->status]) || !in_array($ke, $alur[$p->status], TRUE)) {
            $this->db->trans_rollback();
            return array(FALSE, 'Perubahan status dari "' . $p->status . '" ke "' . $ke . '" tidak diizinkan.');
        }
        $data = array('status' => $ke, 'updated_at' => date('Y-m-d H:i:s'));
        if ($ke === 'Diproses' && $p->metode_bayar === 'transfer' && !$p->bukti_bayar) {
            $this->db->trans_rollback();
            return array(FALSE, 'Bukti transfer belum diunggah pelanggan.');
        }
        if ($ke === 'Dikirim') {
            $resi = trim($resi);
            if ($resi === '' || !preg_match('/^[A-Za-z0-9\-]{5,50}$/', $resi)) {
                $this->db->trans_rollback();
                return array(FALSE, 'Nomor resi wajib diisi (5 sampai 50 huruf, angka, atau tanda hubung).');
            }
            $data['resi'] = $resi;
        }
        if ($ke === 'Dibatalkan') {
            foreach ($this->items($p->id) as $it) {
                $this->db->query('UPDATE produk SET stok = stok + ? WHERE id = ?', array($it->qty, $it->produk_id));
            }
        }
        $this->db->where('id', $p->id)->update('pesanan', $data);
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); return array(FALSE, 'Gagal mengubah status.'); }
        $this->db->trans_commit();
        return array(TRUE, 'Status pesanan ' . $p->kode . ' menjadi ' . $ke . '.');
    }

    public function laporan_bulanan()
    {
        $st = "'" . implode("','", $this->config->item('status_hitung_omzet')) . "'";
        return $this->db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS bulan, COUNT(*) AS jumlah_pesanan,
                SUM(subtotal) AS produk, SUM(ongkir) AS ongkir, SUM(total) AS total
            FROM pesanan WHERE status IN ($st) GROUP BY bulan ORDER BY bulan DESC")->result();
    }

    public function terlaris($n = 5)
    {
        $st = "'" . implode("','", $this->config->item('status_hitung_omzet')) . "'";
        return $this->db->query("SELECT i.nama_produk, SUM(i.qty) AS terjual, SUM(i.subtotal) AS omzet
            FROM pesanan_item i JOIN pesanan p ON p.id = i.pesanan_id WHERE p.status IN ($st)
            GROUP BY i.produk_id, i.nama_produk ORDER BY terjual DESC LIMIT " . (int) $n)->result();
    }

    public function ringkasan()
    {
        $r = array();
        $r['total'] = $this->db->count_all('pesanan');
        $r['menunggu'] = $this->db->where('status', 'Menunggu Pembayaran')->count_all_results('pesanan');
        $r['diproses'] = $this->db->where('status', 'Diproses')->count_all_results('pesanan');
        $st = "'" . implode("','", $this->config->item('status_hitung_omzet')) . "'";
        $r['omzet'] = (int) $this->db->query("SELECT COALESCE(SUM(total),0) AS t FROM pesanan WHERE status IN ($st)")->row()->t;
        return $r;
    }
}
