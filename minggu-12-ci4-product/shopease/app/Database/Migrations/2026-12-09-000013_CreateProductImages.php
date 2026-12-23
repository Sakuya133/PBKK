<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Tabel product_images persis Hands-On Lab Minggu 12 (Tahap 1). `sort_order` ada di migration tambahan. */
class CreateProductImages extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id_image'   => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'id_product' => ['type' => 'INT', 'constraint' => 11, 'null' => false],
            'image'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_image', true);
        $this->forge->addForeignKey('id_product', 'products', 'id_product', 'CASCADE', 'CASCADE', 'fk_image_product');
        $this->forge->createTable('product_images');
    }

    public function down()
    {
        $this->forge->dropTable('product_images', true);
    }
}
