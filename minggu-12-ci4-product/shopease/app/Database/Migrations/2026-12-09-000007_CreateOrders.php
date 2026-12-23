<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOrders extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'address_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'order_number'  => ['type' => 'VARCHAR', 'constraint' => 30],
            'subtotal'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'shipping_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'status'        => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled'], 'default' => 'pending'],
            'notes'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_number');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('user_id', 'users', 'id_user', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('address_id', 'addresses', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('orders');
    }

    public function down()
    {
        $this->forge->dropTable('orders', true);
    }
}
