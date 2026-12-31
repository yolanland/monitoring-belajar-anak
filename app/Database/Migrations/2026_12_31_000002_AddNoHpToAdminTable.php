<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNoHpToAdminTable extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('no_hp', 'admin')) {
            $this->forge->addColumn('admin', [
                'no_hp' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                    'after'      => 'username',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('no_hp', 'admin')) {
            $this->forge->dropColumn('admin', 'no_hp');
        }
    }
}
