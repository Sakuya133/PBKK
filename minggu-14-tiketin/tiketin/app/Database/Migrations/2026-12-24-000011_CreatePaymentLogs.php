<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentLogs extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'payment_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'payload' => ['type' => 'TEXT'],
            'signature_valid' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'result' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'received_at' => ['type' => 'DATETIME'],
            'processed_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('payment_id');
        $this->forge->addKey('gateway_event_id');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('payment_logs', true);
    }

    public function down()
    {
        $this->forge->dropTable('payment_logs', true);
    }
}
