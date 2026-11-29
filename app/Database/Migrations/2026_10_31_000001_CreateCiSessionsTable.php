<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: CreateCiSessionsTable
 *
 * Struktur standar CI4 DatabaseHandler — kompatibel dengan MySQL strict mode.
 * Menggunakan INT unsigned untuk timestamp (unix timestamp),
 * bukan TIMESTAMP SQL agar menghindari error DEFAULT CURRENT_TIMESTAMP di strict mode.
 *
 * Referensi struktur resmi CI4:
 * https://codeigniter.com/user_guide/libraries/sessions.html#database-driver
 */
class CreateCiSessionsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => false,
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => false,
            ],
            'timestamp' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => false,
                'default'  => 0,
            ],
            'data' => [
                'type' => 'BLOB',
                'null' => false,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('timestamp');
        $this->forge->createTable('ci_sessions', true); // IF NOT EXISTS
    }

    public function down(): void
    {
        $this->forge->dropTable('ci_sessions', true);
    }
}
