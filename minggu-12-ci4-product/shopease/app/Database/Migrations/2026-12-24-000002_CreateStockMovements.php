<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel tambahan (pengembangan A): riwayat mutasi stok. Setiap perubahan stok
 * dicatat dengan stok sebelum dan sesudah, alasan, dan pelakunya.
 */
class CreateStockMovements extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id_movement'  => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'id_product'   => ['type' => 'INT', 'constraint' => 11, 'null' => false],
            'type'         => ['type' => 'ENUM', 'constraint' => ['in', 'out', 'adjustment'], 'null' => false],
            'qty'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => false],
            'stock_before' => ['type' => 'INT', 'constraint' => 11, 'null' => false],
            'stock_after'  => ['type' => 'INT', 'constraint' => 11, 'null' => false],
            'reason'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false],
            'id_user'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_movement', true);
        $this->forge->addKey(['id_product', 'created_at']);
        $this->forge->addForeignKey('id_product', 'products', 'id_product', 'CASCADE', 'CASCADE', 'fk_movement_product');
        $this->forge->addForeignKey('id_user', 'users', 'id_user', 'CASCADE', 'SET NULL', 'fk_movement_user');
        $this->forge->createTable('stock_movements');
    }

    public function down()
    {
        $this->forge->dropTable('stock_movements', true);
    }
}
