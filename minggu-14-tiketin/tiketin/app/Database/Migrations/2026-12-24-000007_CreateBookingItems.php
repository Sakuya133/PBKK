<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBookingItems extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'booking_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'ticket_category_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'quantity' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'unit_price' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'subtotal' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'attendees' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('booking_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('ticket_category_id', 'ticket_categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('booking_items', true);
    }

    public function down()
    {
        $this->forge->dropTable('booking_items', true);
    }
}
