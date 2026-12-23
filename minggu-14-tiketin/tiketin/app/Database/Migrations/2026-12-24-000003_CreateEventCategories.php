<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEventCategories extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'category_name' => ['type' => 'VARCHAR', 'constraint' => 80],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('category_name');
        $this->forge->createTable('event_categories', true);
    }

    public function down()
    {
        $this->forge->dropTable('event_categories', true);
    }
}
