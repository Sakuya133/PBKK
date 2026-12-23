<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCheckIns extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'e_ticket_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'officer_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'checkin_time' => ['type' => 'DATETIME'],
            'status' => ['type' => 'ENUM', 'constraint' => ['success', 'rejected'], 'default' => 'success'],
            'note' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('e_ticket_id');
        $this->forge->addKey('officer_id');
        $this->forge->addForeignKey('e_ticket_id', 'e_tickets', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('check_ins', true);
    }

    public function down()
    {
        $this->forge->dropTable('check_ins', true);
    }
}
