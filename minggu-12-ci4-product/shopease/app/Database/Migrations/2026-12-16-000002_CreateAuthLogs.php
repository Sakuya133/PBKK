<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** TAMBAHAN (bukan bagian HOL): catatan audit kejadian autentikasi. */
class CreateAuthLogs extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'email_attempted' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'event'           => ['type' => 'ENUM', 'constraint' => ['login_success', 'login_failed', 'locked', 'logout', 'register', 'password_changed', 'role_changed']],
            'ip_address'      => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'detail'          => ['type' => 'JSON', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('event');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('user_id', 'users', 'id_user', 'CASCADE', 'SET NULL');
        $this->forge->createTable('auth_logs');
    }

    public function down()
    {
        $this->forge->dropTable('auth_logs', true);
    }
}
