<?php

namespace App\Models;

use CodeIgniter\Model;

/** Model riwayat mutasi stok (pengembangan tambahan A). */
class StockMovementModel extends Model
{
    protected $table         = 'stock_movements';
    protected $primaryKey    = 'id_movement';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_product', 'type', 'qty', 'stock_before', 'stock_after', 'reason', 'id_user'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /**
     * Riwayat satu produk dengan filter jenis dan rentang tanggal (YYYY-MM-DD).
     */
    public function history(int $idProduct, ?string $type, ?string $from, ?string $to): static
    {
        $this->select('stock_movements.*, users.name AS user_name', false)
            ->join('users', 'users.id_user = stock_movements.id_user', 'left')
            ->where('stock_movements.id_product', $idProduct);
        if (in_array($type, ['in', 'out', 'adjustment'], true)) {
            $this->where('stock_movements.type', $type);
        }
        if ($from !== null && $from !== '') {
            $this->where('stock_movements.created_at >=', $from . ' 00:00:00');
        }
        if ($to !== null && $to !== '') {
            $this->where('stock_movements.created_at <=', $to . ' 23:59:59');
        }

        return $this->orderBy('stock_movements.id_movement', 'DESC');
    }
}
