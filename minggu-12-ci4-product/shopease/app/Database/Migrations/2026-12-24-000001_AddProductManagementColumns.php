<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kolom tambahan di luar Hands-On Lab (tidak mengubah struktur inti HOL):
 *  - products.is_featured : penanda "unggulan" untuk landing page Minggu 10.
 *  - products.deleted_at  : soft delete (pengembangan tambahan B).
 *  - categories.icon      : ikon kartu kategori di landing page.
 *  - product_images.sort_order : urutan galeri (pengembangan tambahan D).
 */
class AddProductManagementColumns extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'is_featured' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'status'],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true, 'after' => 'updated_at'],
        ]);
        $this->db->query('CREATE INDEX idx_products_deleted ON products (deleted_at)');
        $this->db->query('CREATE INDEX idx_products_status ON products (status)');
        $this->forge->addColumn('categories', [
            'icon' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'description'],
        ]);
        $this->forge->addColumn('product_images', [
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0, 'after' => 'is_primary'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('product_images', 'sort_order');
        $this->forge->dropColumn('categories', 'icon');
        $this->db->query('DROP INDEX idx_products_status ON products');
        $this->db->query('DROP INDEX idx_products_deleted ON products');
        $this->forge->dropColumn('products', ['is_featured', 'deleted_at']);
    }
}
