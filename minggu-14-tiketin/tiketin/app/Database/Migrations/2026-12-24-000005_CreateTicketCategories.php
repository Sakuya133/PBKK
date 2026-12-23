<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTicketCategories extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'event_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'ticket_name' => ['type' => 'VARCHAR', 'constraint' => 80],
            'price' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'quota' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'reserved_qty' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'sold_qty' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'max_per_order' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 5],
            'sale_start' => ['type' => 'DATETIME'],
            'sale_end' => ['type' => 'DATETIME'],
            'status' => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('event_id');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('ticket_categories', true);
        // pengaman terakhir di database: stok terpakai tidak boleh melebihi kuota
        $this->db->query('ALTER TABLE ticket_categories ADD CONSTRAINT chk_stok CHECK (reserved_qty + sold_qty <= quota)');
    }

    public function down()
    {
        $this->forge->dropTable('ticket_categories', true);
    }
}
