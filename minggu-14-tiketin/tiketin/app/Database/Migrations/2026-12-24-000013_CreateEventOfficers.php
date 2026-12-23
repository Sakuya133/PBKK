<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEventOfficers extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'event_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'officer_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'assigned_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['event_id', 'officer_id']);
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('event_officers', true);
    }

    public function down()
    {
        $this->forge->dropTable('event_officers', true);
    }
}
