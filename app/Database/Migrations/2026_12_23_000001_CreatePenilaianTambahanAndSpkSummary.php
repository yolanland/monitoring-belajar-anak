<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: CreatePenilaianTambahanAndSpkSummary
 *
 * 1. Membuat tabel `penilaian_tambahan` untuk Tab Penilaian Tambahan (diisi bebas oleh Guru
 *    beserta pemetaan ke 1 dari 7 aspek perkembangan, skor 1–100, dan catatan guru).
 * 2. Menambahkan kolom `ringkasan_sumber_nilai_json` pada `spk_perhitungan` untuk menyimpan
 *    snapshot gabungan seluruh sumber nilai (IQRO, ABACAGA, Penilaian Tambahan, dan 7 Aspek SPK)
 *    yang membentuk skor akhir perhitungan SAW.
 */
class CreatePenilaianTambahanAndSpkSummary extends Migration
{
    /** @var array<string, string> */
    private array $tableAttributes = [
        'ENGINE' => 'InnoDB',
    ];

    public function up(): void
    {
        if (! $this->db->tableExists('penilaian_tambahan')) {
            $this->forge->addField([
                'id_penilaian_tambahan' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'auto_increment' => true,
                ],
                'id_anak' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => false,
                ],
                'id_kelas' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => false,
                ],
                'id_guru' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => false,
                ],
                'id_periode' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'id_aspek' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => false,
                ],
                'tanggal_nilai' => [
                    'type' => 'DATE',
                    'null' => false,
                ],
                'nama_penilaian' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => false,
                ],
                'nilai' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'catatan_guru' => [
                    'type' => 'TEXT',
                    'null' => true,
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

            $this->forge->addPrimaryKey('id_penilaian_tambahan');
            $this->forge->addKey(['id_anak', 'id_periode'], false, false, 'idx_pt_anak_periode');
            $this->forge->addKey(['id_anak', 'tanggal_nilai'], false, false, 'idx_pt_anak_tgl');
            $this->forge->addKey('id_aspek', false, false, 'idx_pt_aspek');
            $this->forge->addForeignKey('id_anak', 'anak', 'id_anak', 'CASCADE', 'CASCADE', 'fk_pt_anak');
            $this->forge->addForeignKey('id_kelas', 'kelas', 'id_kelas', 'RESTRICT', 'CASCADE', 'fk_pt_kelas');
            $this->forge->addForeignKey('id_guru', 'guru', 'id_guru', 'RESTRICT', 'CASCADE', 'fk_pt_guru');
            $this->forge->addForeignKey('id_periode', 'periode_penilaian', 'id_periode', 'SET NULL', 'CASCADE', 'fk_pt_periode');
            $this->forge->addForeignKey('id_aspek', 'ref_aspek_perkembangan', 'id_aspek', 'RESTRICT', 'CASCADE', 'fk_pt_aspek');
            $this->forge->createTable('penilaian_tambahan', true, $this->tableAttributes);
        }

        if ($this->db->tableExists('spk_perhitungan') && ! $this->db->fieldExists('ringkasan_sumber_nilai_json', 'spk_perhitungan')) {
            $this->forge->addColumn('spk_perhitungan', [
                'ringkasan_sumber_nilai_json' => [
                    'type'  => 'LONGTEXT',
                    'null'  => true,
                    'after' => 'pemetaan_skor_snapshot_json',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('spk_perhitungan') && $this->db->fieldExists('ringkasan_sumber_nilai_json', 'spk_perhitungan')) {
            $this->forge->dropColumn('spk_perhitungan', 'ringkasan_sumber_nilai_json');
        }
        $this->forge->dropTable('penilaian_tambahan', true);
    }
}
