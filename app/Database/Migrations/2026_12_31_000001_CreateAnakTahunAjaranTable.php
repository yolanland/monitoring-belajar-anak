<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAnakTahunAjaranTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('anak_tahun_ajaran')) {
            $this->forge->addField([
                'id_riwayat' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'auto_increment' => true,
                ],
                'id_anak' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => false,
                ],
                'tahun_ajaran' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => false,
                ],
                'id_kelas' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'nama_kelas_snapshot' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => true,
                ],
                'tahun_ke' => [
                    'type'       => 'TINYINT',
                    'constraint' => 2,
                    'unsigned'   => true,
                    'default'    => 1,
                    'null'       => false,
                ],
                'status' => [
                    'type'       => 'ENUM',
                    'constraint' => ['aktif', 'selesai'],
                    'default'    => 'aktif',
                    'null'       => false,
                ],
                'catatan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addPrimaryKey('id_riwayat');
            $this->forge->addUniqueKey(['id_anak', 'tahun_ke'], 'uq_anak_tahun_ke');
            $this->forge->addKey(['id_anak', 'tahun_ajaran'], false, false, 'idx_anak_tahun_ajaran');
            $this->forge->addKey('tahun_ajaran', false, false, 'idx_ata_tahun');
            $this->forge->createTable('anak_tahun_ajaran', true);
        }

        // Backfill otomatis riwayat Tahun ke-1 untuk seluruh anak yang sudah terdaftar
        $defaultTahun = '2026/2027';
        if ($this->db->tableExists('periode_penilaian')) {
            $activePeriode = $this->db->table('periode_penilaian')
                ->select('tahun_ajaran')
                ->orderBy('is_active', 'DESC')
                ->orderBy('id_periode', 'DESC')
                ->get()
                ->getRowArray();
            if (! empty($activePeriode['tahun_ajaran'])) {
                $defaultTahun = (string) $activePeriode['tahun_ajaran'];
            }
        }

        $anakRows = $this->db->table('anak a')
            ->select('a.id_anak, a.id_kelas, a.status, a.tahun_ajaran_masuk, k.nama_kelas')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->get()
            ->getResultArray();

        $nowSql = date('Y-m-d H:i:s');
        foreach ($anakRows as $a) {
            $idAnak = (int) $a['id_anak'];
            $exists = $this->db->table('anak_tahun_ajaran')
                ->where('id_anak', $idAnak)
                ->countAllResults();
            if ($exists > 0) {
                continue;
            }

            $ta     = trim((string) ($a['tahun_ajaran_masuk'] ?? ''));
            $ta     = $ta !== '' ? $ta : $defaultTahun;
            $status = strtolower((string) ($a['status'] ?? 'aktif')) === 'aktif' ? 'aktif' : 'selesai';

            $this->db->table('anak_tahun_ajaran')->insert([
                'id_anak'             => $idAnak,
                'tahun_ajaran'        => $ta,
                'id_kelas'            => ! empty($a['id_kelas']) ? (int) $a['id_kelas'] : null,
                'nama_kelas_snapshot' => ! empty($a['nama_kelas']) ? (string) $a['nama_kelas'] : null,
                'tahun_ke'            => 1,
                'status'              => $status,
                'catatan'             => 'Pendaftaran awal (Tahun ke-1)',
                'created_at'          => $nowSql,
                'updated_at'          => $nowSql,
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('anak_tahun_ajaran')) {
            $this->forge->dropTable('anak_tahun_ajaran', true);
        }
    }
}
