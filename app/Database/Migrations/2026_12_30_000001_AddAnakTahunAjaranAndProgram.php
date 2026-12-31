<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAnakTahunAjaranAndProgram extends Migration
{
    public function up()
    {
        $fields = [];

        if (! $this->db->fieldExists('tahun_ajaran_masuk', 'anak')) {
            $fields['tahun_ajaran_masuk'] = [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'status',
            ];
        }

        if (! $this->db->fieldExists('program_tk', 'anak')) {
            $fields['program_tk'] = [
                'type'       => 'ENUM',
                'constraint' => ['1_tahun', '2_tahun'],
                'default'    => '1_tahun',
                'null'       => false,
                'after'      => 'tahun_ajaran_masuk',
            ];
        }

        if (! empty($fields)) {
            $this->forge->addColumn('anak', $fields);
        }

        // Isi default tahun_ajaran_masuk untuk data anak yang sudah ada dari periode aktif
        $defaultTahun = '2026/2027';
        if ($this->db->tableExists('periode_penilaian')) {
            $activeRow = $this->db->table('periode_penilaian')
                ->select('tahun_ajaran')
                ->orderBy('is_active', 'DESC')
                ->orderBy('id_periode', 'DESC')
                ->get()
                ->getRowArray();
            if (! empty($activeRow['tahun_ajaran'])) {
                $defaultTahun = (string) $activeRow['tahun_ajaran'];
            }
        }

        $this->db->table('anak')
            ->where('tahun_ajaran_masuk IS NULL', null, false)
            ->orWhere('tahun_ajaran_masuk', '')
            ->update(['tahun_ajaran_masuk' => $defaultTahun]);
    }

    public function down()
    {
        if ($this->db->fieldExists('program_tk', 'anak')) {
            $this->forge->dropColumn('anak', 'program_tk');
        }
        if ($this->db->fieldExists('tahun_ajaran_masuk', 'anak')) {
            $this->forge->dropColumn('anak', 'tahun_ajaran_masuk');
        }
    }
}
