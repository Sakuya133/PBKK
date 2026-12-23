<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel categories persis Hands-On Lab Minggu 12 (Tahap 1).
 * Kolom `icon` untuk kartu kategori di landing page ada di migration tambahan
 * AddProductManagementColumns, supaya struktur inti sama dengan modul.
 */
class CreateCategories extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id_category' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => false],
            'description' => ['type' => 'TEXT', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_category', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('categories');
    }

    public function down()
    {
        $this->forge->dropTable('categories', true);
    }
}
