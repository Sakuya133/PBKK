<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Semua perubahan stok lewat kelas ini (pengembangan tambahan A).
 *
 * Baris produk dikunci dengan SELECT ... FOR UPDATE sebelum stok dibaca, sehingga dua
 * permintaan bersamaan tidak dapat sama-sama membaca stok lama lalu menimpanya (lost update)
 * atau membuat stok negatif. Setiap perubahan menulis satu baris stock_movements.
 */
class StockService
{
    public const TYPES = ['in', 'out', 'adjustment'];

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    /**
     * Terapkan mutasi di dalam transaksi milik pemanggil.
     *
     * in         : stok bertambah sebanyak $qty
     * out        : stok berkurang sebanyak $qty (tidak boleh di bawah 0)
     * adjustment : stok diatur menjadi $qty (koreksi); selisihnya dicatat sebagai qty
     *
     * @return array{ok:bool,message:string,before?:int,after?:int}
     */
    public function apply(int $idProduct, string $type, int $qty, string $reason, ?int $idUser): array
    {
        if (! in_array($type, self::TYPES, true)) {
            return ['ok' => false, 'message' => 'Jenis mutasi tidak valid.'];
        }
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'message' => 'Alasan wajib diisi.'];
        }
        if ($qty < 0 || ($type !== 'adjustment' && $qty < 1)) {
            return ['ok' => false, 'message' => 'Jumlah harus bilangan bulat positif.'];
        }

        $row = $this->db->query('SELECT stock FROM products WHERE id_product = ? AND deleted_at IS NULL FOR UPDATE', [$idProduct])->getRowArray();
        if ($row === null) {
            return ['ok' => false, 'message' => 'Produk tidak ditemukan.'];
        }
        $before = (int) $row['stock'];

        $after = match ($type) {
            'in'         => $before + $qty,
            'out'        => $before - $qty,
            'adjustment' => $qty,
        };
        if ($after < 0) {
            return ['ok' => false, 'message' => 'Stok tidak mencukupi. Stok saat ini ' . $before . ', pengurangan ' . $qty . '.'];
        }
        if ($after > 2_000_000_000) {
            return ['ok' => false, 'message' => 'Stok melebihi batas maksimum.'];
        }
        $delta = abs($after - $before);
        if ($delta === 0) {
            return ['ok' => false, 'message' => 'Stok sudah sama dengan ' . $before . ', tidak ada yang diubah.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('products')->where('id_product', $idProduct)->update(['stock' => $after, 'updated_at' => $now]);
        $this->db->table('stock_movements')->insert([
            'id_product'   => $idProduct,
            'type'         => $type,
            'qty'          => $delta,
            'stock_before' => $before,
            'stock_after'  => $after,
            'reason'       => mb_substr($reason, 0, 255),
            'id_user'      => $idUser,
            'created_at'   => $now,
        ]);

        return ['ok' => true, 'message' => 'Stok berhasil diperbarui.', 'before' => $before, 'after' => $after];
    }

    /** Mutasi dengan transaksi sendiri (dipakai halaman inventori). */
    public function mutate(int $idProduct, string $type, int $qty, string $reason, ?int $idUser): array
    {
        $this->db->transBegin();
        try {
            $r = $this->apply($idProduct, $type, $qty, $reason, $idUser);
            if ($r['ok']) {
                $this->db->transCommit();
            } else {
                $this->db->transRollback();
            }

            return $r;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Mutasi stok gagal: ' . $e->getMessage());

            return ['ok' => false, 'message' => 'Mutasi stok gagal disimpan. Coba lagi.'];
        }
    }

    /** Catat stok awal produk baru (stok sudah tertulis pada baris produk). */
    public function recordInitial(int $idProduct, int $stock, ?int $idUser): void
    {
        if ($stock < 1) {
            return;
        }
        $this->db->table('stock_movements')->insert([
            'id_product' => $idProduct, 'type' => 'in', 'qty' => $stock,
            'stock_before' => 0, 'stock_after' => $stock, 'reason' => 'Stok awal',
            'id_user' => $idUser, 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
