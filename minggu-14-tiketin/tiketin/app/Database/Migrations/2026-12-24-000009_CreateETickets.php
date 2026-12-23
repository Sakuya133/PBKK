<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateETickets extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'booking_item_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'ticket_code' => ['type' => 'VARCHAR', 'constraint' => 24],
            'attendee_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'attendee_email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'qr_token' => ['type' => 'CHAR', 'constraint' => 32],
            'status' => ['type' => 'ENUM', 'constraint' => ['valid', 'used', 'cancelled'], 'default' => 'valid'],
            'issued_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket_code');
        $this->forge->addUniqueKey('qr_token');
        $this->forge->addKey('booking_item_id');
        $this->forge->addForeignKey('booking_item_id', 'booking_items', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('e_tickets', true);
    }

    public function down()
    {
        $this->forge->dropTable('e_tickets', true);
    }
}
