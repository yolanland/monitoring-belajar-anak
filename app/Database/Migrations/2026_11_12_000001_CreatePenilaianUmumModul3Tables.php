<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: CreatePenilaianUmumModul3Tables
 *
 * Membuat 6 tabel relasional baru untuk Modul 3 (Monitoring Perkembangan Anak - Penilaian Umum 7 Aspek).
 * Bersifat non-destruktif & idempotent:
 * - Tidak mengubah, menghapus, atau memodifikasi tabel lama (penilaian_umum, penilaian_iqro, penilaian_abacaga, anak, guru, kelas).
 * - Menerapkan ON DELETE RESTRICT pada riwayat anak, header/detail/log penilaian agar histori tidak pernah terhapus otomatis.
 * - Menerapkan ON DELETE SET NULL pada relasi kelas dengan menyimpan snapshot nama kelas di header.
 */
class CreatePenilaianUmumModul3Tables extends Migration
{
    /**
     * Atribut tabel standar agar seragam dengan tabel existing database monitoring.
     *
     * @var array<string, string>
     */
    private array $tableAttributes = [
        'ENGINE' => 'InnoDB',
    ];

    public function up(): void
    {
        $this->createRefAspekPerkembanganTable();
        $this->createIndikatorPerkembanganTable();
        $this->createPeriodePenilaianTable();
        $this->createPenilaianUmumHeaderTable();
        $this->createPenilaianUmumDetailTable();
        $this->createPenilaianUmumLogTable();
    }

    public function down(): void
    {
        // Urutan terbalik sesuai ketergantungan Foreign Key (ON DELETE RESTRICT).
        // Hanya menghapus 6 tabel baru Modul 3 — tabel lama tidak tersentuh.
        $this->forge->dropTable('penilaian_umum_log', true);
        $this->forge->dropTable('penilaian_umum_detail', true);
        $this->forge->dropTable('penilaian_umum_header', true);
        $this->forge->dropTable('periode_penilaian', true);
        $this->forge->dropTable('indikator_perkembangan', true);
        $this->forge->dropTable('ref_aspek_perkembangan', true);
    }

    private function createRefAspekPerkembanganTable(): void
    {
        if ($this->db->tableExists('ref_aspek_perkembangan')) {
            return;
        }

        $this->forge->addField([
            'id_aspek' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'kode_aspek' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => false,
            ],
            'nama_aspek' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'deskripsi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'pedoman_penilaian' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'rubrik_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'status_validasi' => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'tervalidasi'],
                'default'    => 'draft',
                'null'       => false,
            ],
            'catatan_validasi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'divalidasi_oleh_admin' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'divalidasi_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'usulan_rubrik_catatan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'usulan_rubrik_oleh_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'usulan_rubrik_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'urutan' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => false,
                'default'    => 1,
                'null'       => false,
            ],
            'is_wajib' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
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

        $this->forge->addPrimaryKey('id_aspek');
        $this->forge->addUniqueKey('kode_aspek', 'uq_kode_aspek');
        $this->forge->addKey('divalidasi_oleh_admin');
        $this->forge->addKey('usulan_rubrik_oleh_guru');
        $this->forge->addForeignKey('divalidasi_oleh_admin', 'admin', 'id_admin', 'CASCADE', 'SET NULL', 'fk_aspek_admin_validasi');
        $this->forge->addForeignKey('usulan_rubrik_oleh_guru', 'guru', 'id_guru', 'CASCADE', 'SET NULL', 'fk_aspek_guru_usulan');
        $this->forge->createTable('ref_aspek_perkembangan', true, $this->tableAttributes);
    }

    private function createIndikatorPerkembanganTable(): void
    {
        if ($this->db->tableExists('indikator_perkembangan')) {
            return;
        }

        $this->forge->addField([
            'id_indikator' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'id_aspek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'nama_indikator' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'contoh_kegiatan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'kriteria_rubrik' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'urutan' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => false,
                'default'    => 1,
                'null'       => false,
            ],
            'status_persetujuan' => [
                'type'       => 'ENUM',
                'constraint' => ['disetujui', 'usulan_baru', 'usulan_ubah', 'ditolak'],
                'default'    => 'disetujui',
                'null'       => false,
            ],
            'id_indikator_induk' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'status_validasi' => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'tervalidasi'],
                'default'    => 'draft',
                'null'       => false,
            ],
            'diusulkan_oleh_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'nama_guru_pengusul' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'catatan_usulan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'catatan_admin' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'disetujui_oleh_admin' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'disetujui_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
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

        $this->forge->addPrimaryKey('id_indikator');
        $this->forge->addKey('id_aspek');
        $this->forge->addKey('id_indikator_induk');
        $this->forge->addKey('status_persetujuan');
        $this->forge->addKey('diusulkan_oleh_guru');
        $this->forge->addKey('disetujui_oleh_admin');
        $this->forge->addForeignKey('id_aspek', 'ref_aspek_perkembangan', 'id_aspek', 'CASCADE', 'RESTRICT', 'fk_indikator_aspek');
        $this->forge->addForeignKey('diusulkan_oleh_guru', 'guru', 'id_guru', 'CASCADE', 'SET NULL', 'fk_indikator_guru_pengusul');
        $this->forge->addForeignKey('disetujui_oleh_admin', 'admin', 'id_admin', 'CASCADE', 'SET NULL', 'fk_indikator_admin_setuju');
        $this->forge->createTable('indikator_perkembangan', true, $this->tableAttributes);
    }

    private function createPeriodePenilaianTable(): void
    {
        if ($this->db->tableExists('periode_penilaian')) {
            return;
        }

        $this->forge->addField([
            'id_periode' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'nama_periode' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'tahun_ajaran' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'semester' => [
                'type'       => 'ENUM',
                'constraint' => ['Ganjil', 'Genap'],
                'null'       => false,
            ],
            'jenis_periode' => [
                'type'       => 'ENUM',
                'constraint' => ['Mingguan', 'Bulanan', 'Triwulan', 'Semester'],
                'default'    => 'Bulanan',
                'null'       => false,
            ],
            'tanggal_mulai' => [
                'type' => 'DATE',
                'null' => false,
            ],
            'tanggal_selesai' => [
                'type' => 'DATE',
                'null' => false,
            ],
            'keterangan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
            ],
            'created_by_admin' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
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

        $this->forge->addPrimaryKey('id_periode');
        $this->forge->addKey('tahun_ajaran');
        $this->forge->addKey('is_active');
        $this->forge->addKey('created_by_admin');
        $this->forge->addForeignKey('created_by_admin', 'admin', 'id_admin', 'CASCADE', 'SET NULL', 'fk_periode_admin');
        $this->forge->createTable('periode_penilaian', true, $this->tableAttributes);
    }

    private function createPenilaianUmumHeaderTable(): void
    {
        if ($this->db->tableExists('penilaian_umum_header')) {
            return;
        }

        $this->forge->addField([
            'id_penilaian' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'id_anak' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'nama_anak_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'nomor_induk_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'nisn_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 25,
                'null'       => true,
            ],
            'id_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'nama_guru_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'id_kelas' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'nama_kelas_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => '',
                'null'       => false,
            ],
            'id_periode' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'tanggal_nilai' => [
                'type' => 'DATE',
                'null' => false,
            ],
            'catatan_guru' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'versi' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 1,
                'null'       => false,
            ],
            'updated_by_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id_penilaian');
        $this->forge->addUniqueKey(['id_anak', 'id_periode', 'tanggal_nilai'], 'uq_anak_periode_tanggal');
        $this->forge->addKey('id_anak');
        $this->forge->addKey('id_guru');
        $this->forge->addKey('id_kelas');
        $this->forge->addKey('id_periode');
        $this->forge->addKey('tanggal_nilai');
        $this->forge->addKey('updated_by_guru');

        // Konsistensi FK:
        // - Riwayat anak & penilaian tidak boleh terhapus otomatis saat anak/guru/periode dihapus (RESTRICT).
        // - Kelas boleh SET NULL karena nama_kelas_snapshot tersimpan.
        $this->forge->addForeignKey('id_anak', 'anak', 'id_anak', 'CASCADE', 'RESTRICT', 'fk_pumum_header_anak');
        $this->forge->addForeignKey('id_guru', 'guru', 'id_guru', 'CASCADE', 'RESTRICT', 'fk_pumum_header_guru');
        $this->forge->addForeignKey('id_kelas', 'kelas', 'id_kelas', 'CASCADE', 'SET NULL', 'fk_pumum_header_kelas');
        $this->forge->addForeignKey('id_periode', 'periode_penilaian', 'id_periode', 'CASCADE', 'RESTRICT', 'fk_pumum_header_periode');
        $this->forge->addForeignKey('updated_by_guru', 'guru', 'id_guru', 'CASCADE', 'SET NULL', 'fk_pumum_header_updated_guru');

        $this->forge->createTable('penilaian_umum_header', true, $this->tableAttributes);
    }

    private function createPenilaianUmumDetailTable(): void
    {
        if (! $this->db->tableExists('penilaian_umum_detail')) {
            $this->forge->addField([
                'id_detail' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => false,
                    'auto_increment' => true,
                ],
                'id_penilaian' => [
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
                'nama_aspek_snapshot' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => false,
                ],
                'nilai' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'indikator_teramati_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'catatan_aspek' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
            ]);

            $this->forge->addPrimaryKey('id_detail');
            $this->forge->addUniqueKey(['id_penilaian', 'id_aspek'], 'uq_header_aspek');
            $this->forge->addKey('id_penilaian');
            $this->forge->addKey('id_aspek');

            // Detail penilaian tidak boleh terhapus otomatis.
            $this->forge->addForeignKey('id_penilaian', 'penilaian_umum_header', 'id_penilaian', 'CASCADE', 'RESTRICT', 'fk_pumum_detail_header');
            $this->forge->addForeignKey('id_aspek', 'ref_aspek_perkembangan', 'id_aspek', 'CASCADE', 'RESTRICT', 'fk_pumum_detail_aspek');

            $this->forge->createTable('penilaian_umum_detail', true, $this->tableAttributes);
        }

        // Guard idempoten untuk CHECK constraint skor 1..100
        $chkExists = (int) ($this->db->query("
            SELECT COUNT(*) AS cnt
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'penilaian_umum_detail'
              AND CONSTRAINT_NAME = 'chk_penilaian_umum_nilai'
        ")->getRowArray()['cnt'] ?? 0);

        if ($chkExists === 0) {
            $this->db->query('ALTER TABLE `penilaian_umum_detail` ADD CONSTRAINT `chk_penilaian_umum_nilai` CHECK (`nilai` >= 1 AND `nilai` <= 100)');
        }
    }

    private function createPenilaianUmumLogTable(): void
    {
        if ($this->db->tableExists('penilaian_umum_log')) {
            return;
        }

        $this->forge->addField([
            'id_log' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'id_penilaian' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'versi_sebelumnya' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_guru_penilai_sebelumnya' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'nama_guru_penilai_sebelumnya' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'id_guru_pengubah' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
            ],
            'nama_guru_pengubah_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'tanggal_nilai_sebelumnya' => [
                'type' => 'DATE',
                'null' => false,
            ],
            'id_periode_sebelumnya' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => false,
            ],
            'periode_snapshot_json' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'catatan_guru_sebelumnya' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'snapshot_aspek_json' => [
                'type' => 'LONGTEXT',
                'null' => false,
            ],
            'alasan_perubahan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
        ]);

        $this->forge->addPrimaryKey('id_log');
        $this->forge->addKey('id_penilaian');
        $this->forge->addKey('id_guru_penilai_sebelumnya');
        $this->forge->addKey('id_guru_pengubah');

        // Log revisi tidak boleh terhapus otomatis.
        $this->forge->addForeignKey('id_penilaian', 'penilaian_umum_header', 'id_penilaian', 'CASCADE', 'RESTRICT', 'fk_pumum_log_header');
        $this->forge->addForeignKey('id_guru_penilai_sebelumnya', 'guru', 'id_guru', 'CASCADE', 'SET NULL', 'fk_pumum_log_guru_awal');
        $this->forge->addForeignKey('id_guru_pengubah', 'guru', 'id_guru', 'CASCADE', 'SET NULL', 'fk_pumum_log_guru_ubah');

        $this->forge->createTable('penilaian_umum_log', true, $this->tableAttributes);
    }
}
