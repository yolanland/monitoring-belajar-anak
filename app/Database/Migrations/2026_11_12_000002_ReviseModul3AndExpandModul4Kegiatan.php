<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: ReviseModul3AndExpandModul4Kegiatan
 *
 * Revisi non-destruktif untuk arsitektur baru Modul 3 & ekspansi Modul 4 (`kegiatan`):
 * 1. Memperluas tabel existing `kegiatan` (yang sebelumnya hanya memiliki `id_kegiatan`, `nama_kegiatan`)
 *    dengan deskripsi, tujuan pembelajaran, indikator dilatih, tingkat kesulitan, alat/bahan,
 *    langkah pelaksanaan, hasil diharapkan, flag aktif, serta audit kolom Guru.
 * 2. Menambahkan tabel relasi `kegiatan_aspek` (satu kegiatan bisa terhubung ke >= 1 aspek perkembangan)
 *    dan `kegiatan_indikator` (hubungan kegiatan ke indikator pengamatan yang relevan).
 * 3. Menambahkan kolom audit Guru (`created_by_guru` / `updated_by_guru`) pada tabel Modul 3 yang relevan.
 * 4. Mempromosikan 7 aspek wajib & indikator aktif disetujui ke `status_validasi = 'tervalidasi'` agar Guru
 *    dapat langsung mengelola dan menilai tanpa bottleneck persetujuan Admin.
 *
 * Tidak menghapus/mengubah data maupun skema tabel lama (`penilaian_umum`, `penilaian_iqro`, `penilaian_abacaga`, `anak`, `guru`, `kelas`, `orang_tua`).
 */
class ReviseModul3AndExpandModul4Kegiatan extends Migration
{
    private array $tableAttributes = [
        'ENGINE' => 'InnoDB',
    ];

    public function up(): void
    {
        $this->expandKegiatanTable();
        $this->createKegiatanAspekTable();
        $this->createKegiatanIndikatorTable();
        $this->addGuruAuditColumnsToModul3Tables();
        $this->promoteExistingSeededMasterData();
    }

    public function down(): void
    {
        $this->forge->dropTable('kegiatan_indikator', true);
        $this->forge->dropTable('kegiatan_aspek', true);

        $this->dropForeignKeyIfExists('kegiatan', 'fk_kegiatan_created_guru');
        $this->dropForeignKeyIfExists('kegiatan', 'fk_kegiatan_updated_guru');
        $this->dropColumnsIfExist('kegiatan', [
            'deskripsi_kegiatan',
            'tujuan_pembelajaran',
            'indikator_dilatih',
            'tingkat_kesulitan',
            'alat_bahan',
            'langkah_pelaksanaan',
            'hasil_diharapkan',
            'is_active',
            'created_by_guru',
            'updated_by_guru',
            'created_at',
            'updated_at',
        ]);

        $this->dropForeignKeyIfExists('ref_aspek_perkembangan', 'fk_aspek_updated_by_guru');
        $this->dropColumnsIfExist('ref_aspek_perkembangan', ['updated_by_guru']);

        $this->dropForeignKeyIfExists('indikator_perkembangan', 'fk_indikator_created_by_guru');
        $this->dropForeignKeyIfExists('indikator_perkembangan', 'fk_indikator_updated_by_guru');
        $this->dropColumnsIfExist('indikator_perkembangan', ['created_by_guru', 'updated_by_guru']);

        $this->dropForeignKeyIfExists('periode_penilaian', 'fk_periode_created_by_guru');
        $this->dropForeignKeyIfExists('periode_penilaian', 'fk_periode_updated_by_guru');
        $this->dropColumnsIfExist('periode_penilaian', ['created_by_guru', 'updated_by_guru']);
    }

    private function expandKegiatanTable(): void
    {
        if (! $this->db->tableExists('kegiatan')) {
            return;
        }

        $columns = [
            'deskripsi_kegiatan' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'nama_kegiatan',
            ],
            'tujuan_pembelajaran' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'deskripsi_kegiatan',
            ],
            'indikator_dilatih' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'tujuan_pembelajaran',
            ],
            'tingkat_kesulitan' => [
                'type'       => 'ENUM',
                'constraint' => ['mudah', 'sedang', 'sulit'],
                'default'    => 'sedang',
                'null'       => false,
                'after'      => 'indikator_dilatih',
            ],
            'alat_bahan' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'tingkat_kesulitan',
            ],
            'langkah_pelaksanaan' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'alat_bahan',
            ],
            'hasil_diharapkan' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'langkah_pelaksanaan',
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
                'after'      => 'hasil_diharapkan',
            ],
            'created_by_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
                'after'      => 'is_active',
            ],
            'updated_by_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
                'after'      => 'created_by_guru',
            ],
            'created_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'updated_by_guru',
            ],
            'updated_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'created_at',
            ],
        ];

        $toAdd = [];
        foreach ($columns as $name => $def) {
            if (! $this->db->fieldExists($name, 'kegiatan')) {
                $toAdd[$name] = $def;
            }
        }

        if (! empty($toAdd)) {
            $this->forge->addColumn('kegiatan', $toAdd);
        }

        $this->addIndexIfNotExists('kegiatan', 'idx_kegiatan_active_diff', '(`is_active`, `tingkat_kesulitan`)');
        $this->addIndexIfNotExists('kegiatan', 'idx_kegiatan_created_guru', '(`created_by_guru`)');
        $this->addIndexIfNotExists('kegiatan', 'idx_kegiatan_updated_guru', '(`updated_by_guru`)');

        $this->addForeignKeyIfNotExists(
            'kegiatan',
            'fk_kegiatan_created_guru',
            '(`created_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE'
        );
        $this->addForeignKeyIfNotExists(
            'kegiatan',
            'fk_kegiatan_updated_guru',
            '(`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    private function createKegiatanAspekTable(): void
    {
        if ($this->db->tableExists('kegiatan_aspek')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'id_kegiatan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'id_aspek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'bobot_relevansi' => [
                'type'       => 'DECIMAL',
                'constraint' => '4,2',
                'default'    => 1.00,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['id_kegiatan', 'id_aspek'], 'uq_kegiatan_aspek');
        $this->forge->addKey('id_aspek');
        $this->forge->addForeignKey('id_kegiatan', 'kegiatan', 'id_kegiatan', 'CASCADE', 'CASCADE', 'fk_keg_aspek_kegiatan');
        $this->forge->addForeignKey('id_aspek', 'ref_aspek_perkembangan', 'id_aspek', 'CASCADE', 'RESTRICT', 'fk_keg_aspek_aspek');
        $this->forge->createTable('kegiatan_aspek', true, $this->tableAttributes);
    }

    private function createKegiatanIndikatorTable(): void
    {
        if ($this->db->tableExists('kegiatan_indikator')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'id_kegiatan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'id_indikator' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['id_kegiatan', 'id_indikator'], 'uq_kegiatan_indikator');
        $this->forge->addKey('id_indikator');
        $this->forge->addForeignKey('id_kegiatan', 'kegiatan', 'id_kegiatan', 'CASCADE', 'CASCADE', 'fk_keg_ind_kegiatan');
        $this->forge->addForeignKey('id_indikator', 'indikator_perkembangan', 'id_indikator', 'CASCADE', 'RESTRICT', 'fk_keg_ind_indikator');
        $this->forge->createTable('kegiatan_indikator', true, $this->tableAttributes);
    }

    private function addGuruAuditColumnsToModul3Tables(): void
    {
        // ref_aspek_perkembangan: updated_by_guru
        if ($this->db->tableExists('ref_aspek_perkembangan') && ! $this->db->fieldExists('updated_by_guru', 'ref_aspek_perkembangan')) {
            $this->forge->addColumn('ref_aspek_perkembangan', [
                'updated_by_guru' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                    'after'      => 'usulan_rubrik_pada',
                ],
            ]);
            $this->addIndexIfNotExists('ref_aspek_perkembangan', 'idx_aspek_updated_guru', '(`updated_by_guru`)');
            $this->addForeignKeyIfNotExists(
                'ref_aspek_perkembangan',
                'fk_aspek_updated_by_guru',
                '(`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE'
            );
        }

        // indikator_perkembangan: created_by_guru, updated_by_guru
        if ($this->db->tableExists('indikator_perkembangan')) {
            $toAdd = [];
            if (! $this->db->fieldExists('created_by_guru', 'indikator_perkembangan')) {
                $toAdd['created_by_guru'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                    'after'      => 'disetujui_pada',
                ];
            }
            if (! $this->db->fieldExists('updated_by_guru', 'indikator_perkembangan')) {
                $toAdd['updated_by_guru'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                    'after'      => isset($toAdd['created_by_guru']) ? 'created_by_guru' : 'disetujui_pada',
                ];
            }
            if (! empty($toAdd)) {
                $this->forge->addColumn('indikator_perkembangan', $toAdd);
            }
            $this->addIndexIfNotExists('indikator_perkembangan', 'idx_indikator_created_guru', '(`created_by_guru`)');
            $this->addIndexIfNotExists('indikator_perkembangan', 'idx_indikator_updated_guru', '(`updated_by_guru`)');
            $this->addForeignKeyIfNotExists(
                'indikator_perkembangan',
                'fk_indikator_created_by_guru',
                '(`created_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE'
            );
            $this->addForeignKeyIfNotExists(
                'indikator_perkembangan',
                'fk_indikator_updated_by_guru',
                '(`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE'
            );
        }

        // periode_penilaian: created_by_guru, updated_by_guru
        if ($this->db->tableExists('periode_penilaian')) {
            $toAdd = [];
            if (! $this->db->fieldExists('created_by_guru', 'periode_penilaian')) {
                $toAdd['created_by_guru'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                    'after'      => 'created_by_admin',
                ];
            }
            if (! $this->db->fieldExists('updated_by_guru', 'periode_penilaian')) {
                $toAdd['updated_by_guru'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => false,
                    'null'       => true,
                    'after'      => isset($toAdd['created_by_guru']) ? 'created_by_guru' : 'created_by_admin',
                ];
            }
            if (! empty($toAdd)) {
                $this->forge->addColumn('periode_penilaian', $toAdd);
            }
            $this->addIndexIfNotExists('periode_penilaian', 'idx_periode_created_guru', '(`created_by_guru`)');
            $this->addIndexIfNotExists('periode_penilaian', 'idx_periode_updated_guru', '(`updated_by_guru`)');
            $this->addForeignKeyIfNotExists(
                'periode_penilaian',
                'fk_periode_created_by_guru',
                '(`created_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE'
            );
            $this->addForeignKeyIfNotExists(
                'periode_penilaian',
                'fk_periode_updated_by_guru',
                '(`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE'
            );
        }
    }

    private function promoteExistingSeededMasterData(): void
    {
        if ($this->db->tableExists('ref_aspek_perkembangan')) {
            $this->db->table('ref_aspek_perkembangan')
                ->where('is_wajib', 1)
                ->where('is_active', 1)
                ->where('status_validasi', 'draft')
                ->update([
                    'status_validasi' => 'tervalidasi',
                ]);
        }

        if ($this->db->tableExists('indikator_perkembangan')) {
            $this->db->table('indikator_perkembangan')
                ->where('status_persetujuan', 'disetujui')
                ->where('is_active', 1)
                ->where('status_validasi', 'draft')
                ->update([
                    'status_validasi' => 'tervalidasi',
                ]);
        }
    }

    private function addIndexIfNotExists(string $table, string $indexName, string $columnExpr): void
    {
        $row = $this->db->query(
            'SHOW INDEX FROM `' . $table . '` WHERE Key_name = ?',
            [$indexName]
        )->getRowArray();

        if (! $row) {
            $this->db->query('ALTER TABLE `' . $table . '` ADD INDEX `' . $indexName . '` ' . $columnExpr);
        }
    }

    private function addForeignKeyIfNotExists(string $table, string $fkName, string $definition): void
    {
        $dbName = $this->db->getDatabase();
        $row    = $this->db->query(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = "FOREIGN KEY"',
            [$dbName, $table, $fkName]
        )->getRowArray();

        if (! $row) {
            $this->db->query('ALTER TABLE `' . $table . '` ADD CONSTRAINT `' . $fkName . '` FOREIGN KEY ' . $definition);
        }
    }

    private function dropForeignKeyIfExists(string $table, string $fkName): void
    {
        if (! $this->db->tableExists($table)) {
            return;
        }
        $dbName = $this->db->getDatabase();
        $row    = $this->db->query(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = "FOREIGN KEY"',
            [$dbName, $table, $fkName]
        )->getRowArray();

        if ($row) {
            $this->db->query('ALTER TABLE `' . $table . '` DROP FOREIGN KEY `' . $fkName . '`');
        }
    }

    private function dropColumnsIfExist(string $table, array $columns): void
    {
        if (! $this->db->tableExists($table)) {
            return;
        }
        foreach ($columns as $col) {
            if ($this->db->fieldExists($col, $table)) {
                $this->forge->dropColumn($table, $col);
            }
        }
    }
}

