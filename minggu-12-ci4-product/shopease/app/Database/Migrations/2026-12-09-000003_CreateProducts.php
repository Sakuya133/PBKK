<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel products persis Hands-On Lab Minggu 12 (Tahap 1), termasuk constraint
 * fk_product_category (ON UPDATE CASCADE, ON DELETE RESTRICT).
 * Kolom tambahan (is_featured, deleted_at) ada di migration AddProductManagementColumns,
 * dan sold_count di AddSoldCountToProducts.
 */
class CreateProducts extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id_product'  => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'id_category' => ['type' => 'INT', 'constraint' => 11, 'null' => false],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => false],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => false],
            'description' => ['type' => 'TEXT', 'null' => true],
            'price'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => false, 'default' => 0],
            'stock'       => ['type' => 'INT', 'constraint' => 11, 'null' => false, 'default' => 0],
            'status'      => ['type' => 'ENUM', 'constraint' => ['tersedia', 'tidak_tersedia'], 'null' => false, 'default' => 'tersedia'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_product', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addForeignKey('id_category', 'categories', 'id_category', 'CASCADE', 'RESTRICT', 'fk_product_category');
        $this->forge->createTable('products');
    }

    public function down()
    {
        $this->forge->dropTable('products', true);
    }
}
