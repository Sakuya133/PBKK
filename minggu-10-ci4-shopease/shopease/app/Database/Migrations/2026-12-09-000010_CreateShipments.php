<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateShipments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'order_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'courier'         => ['type' => 'VARCHAR', 'constraint' => 40],
            'service'         => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'tracking_number' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'status'          => ['type' => 'ENUM', 'constraint' => ['pending', 'shipped', 'delivered'], 'default' => 'pending'],
            'shipped_at'      => ['type' => 'DATETIME', 'null' => true],
            'delivered_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('shipments');
    }

    public function down()
    {
        $this->forge->dropTable('shipments', true);
    }
}
