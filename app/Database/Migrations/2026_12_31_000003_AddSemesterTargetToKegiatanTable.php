<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSemesterTargetToKegiatanTable extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('semester_target', 'kegiatan')) {
            $this->forge->addColumn('kegiatan', [
                'semester_target' => [
                    'type'       => 'ENUM',
                    'constraint' => ['Ganjil', 'Genap'],
                    'default'    => 'Ganjil',
                    'null'       => false,
                    'after'      => 'tingkat_kesulitan',
                ],
            ]);
        }

        // Backfill: kegiatan yang hanya terpasang di semester Genap otomatis diberi label Genap
        if ($this->db->tableExists('kegiatan_periode') && $this->db->tableExists('periode_penilaian')) {
            $genapOnly = $this->db->query("
                SELECT kp.id_kegiatan
                FROM kegiatan_periode kp
                JOIN periode_penilaian p ON kp.id_periode = p.id_periode
                GROUP BY kp.id_kegiatan
                HAVING SUM(CASE WHEN p.semester = 'Genap' THEN 1 ELSE 0 END) > 0
                   AND SUM(CASE WHEN p.semester = 'Ganjil' THEN 1 ELSE 0 END) = 0
            ")->getResultArray();

            if (! empty($genapOnly)) {
                $ids = array_map(static fn (array $r): int => (int) $r['id_kegiatan'], $genapOnly);
                $this->db->table('kegiatan')
                    ->whereIn('id_kegiatan', $ids)
                    ->update(['semester_target' => 'Genap']);
            }
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('semester_target', 'kegiatan')) {
            $this->forge->dropColumn('kegiatan', 'semester_target');
        }
    }
}
