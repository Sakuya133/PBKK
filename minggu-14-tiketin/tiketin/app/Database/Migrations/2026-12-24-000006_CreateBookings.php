<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBookings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'booking_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'event_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'buyer_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'buyer_email' => ['type' => 'VARCHAR', 'constraint' => 150],
            'buyer_phone' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'booking_date' => ['type' => 'DATETIME'],
            'subtotal' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'admin_fee' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'discount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'status' => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'expired', 'cancelled', 'refunded'], 'default' => 'pending'],
            'expired_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('booking_code');
        $this->forge->addKey('user_id');
        $this->forge->addKey('event_id');
        $this->forge->addKey('status');
        $this->forge->addKey('expired_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('bookings', true);
    }

    public function down()
    {
        $this->forge->dropTable('bookings', true);
    }
}
