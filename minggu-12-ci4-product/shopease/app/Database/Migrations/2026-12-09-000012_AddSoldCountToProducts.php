<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSoldCountToProducts extends Migration
{
    public function up()
    {
        // Tambahan di luar PRD: jumlah terjual, dipakai untuk bagian "Produk Terlaris".
        $this->forge->addColumn('products', [
            'sold_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0, 'after' => 'stock'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('products', 'sold_count');
    }
}
