<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: CreateModul5SpkSawTables
 *
 * Membuat 8 tabel relasional baru untuk Modul 5 (SPK Rekomendasi Kegiatan Pembelajaran - SAW)
 * secara additive & idempotent tanpa mengubah/menghapus tabel lama Modul 1–4.
 *
 * Daftar tabel baru:
 * 1. kegiatan_periode             : Relasi kegiatan pembelajaran ke periode/semester (`periode_penilaian`).
 * 2. spk_konfigurasi_saw          : Header versi konfigurasi kriteria, bobot, & pemetaan skor SAW.
 * 3. spk_kriteria                 : Daftar kriteria SAW (benefit/cost, bobot %, sumber nilai, rubrik).
 * 4. spk_pemetaan_skor            : Konfigurasi pemetaan skor perkembangan anak (1-100) ke kesesuaian (1-5).
 * 5. spk_alternatif_nilai         : Nilai alternatif kegiatan per aspek & kriteria (skala 1-5).
 * 6. spk_perhitungan              : Header riwayat proses perhitungan SAW beserta snapshot bobot & konfigurasi.
 * 7. spk_rekomendasi_detail       : Hasil rekomendasi terbaik per aspek (maksimal 7 aspek per perhitungan).
 * 8. spk_perhitungan_alternatif   : Rincian matriks x_ij, r_ij, w_j*r_ij, & V_i semua kandidat alternatif.
 */
class CreateModul5SpkSawTables extends Migration
{
    /** @var array<string, string> */
    private array $tableAttributes = [
        'ENGINE' => 'InnoDB',
    ];

    public function up(): void
    {
        $this->createKegiatanPeriodeTable();
        $this->createSpkKonfigurasiSawTable();
        $this->createSpkKriteriaTable();
        $this->createSpkPemetaanSkorTable();
        $this->createSpkAlternatifNilaiTable();
        $this->createSpkPerhitunganTable();
        $this->createSpkRekomendasiDetailTable();
        $this->createSpkPerhitunganAlternatifTable();
    }

    public function down(): void
    {
        // Urutan terbalik sesuai Foreign Key (ON DELETE RESTRICT)
        $this->forge->dropTable('spk_perhitungan_alternatif', true);
        $this->forge->dropTable('spk_rekomendasi_detail', true);
        $this->forge->dropTable('spk_perhitungan', true);
        $this->forge->dropTable('spk_alternatif_nilai', true);
        $this->forge->dropTable('spk_pemetaan_skor', true);
        $this->forge->dropTable('spk_kriteria', true);
        $this->forge->dropTable('spk_konfigurasi_saw', true);
        $this->forge->dropTable('kegiatan_periode', true);
    }

    private function createKegiatanPeriodeTable(): void
    {
        if ($this->db->tableExists('kegiatan_periode')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'id_kegiatan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_periode' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
            ],
            'catatan_semester' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_by_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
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

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['id_kegiatan', 'id_periode'], 'uq_kegiatan_periode');
        $this->forge->addKey('id_periode', false, false, 'idx_kp_periode');
        $this->forge->addKey('created_by_guru', false, false, 'idx_kp_guru');
        $this->forge->addForeignKey('id_kegiatan', 'kegiatan', 'id_kegiatan', 'CASCADE', 'CASCADE', 'fk_kp_kegiatan');
        $this->forge->addForeignKey('id_periode', 'periode_penilaian', 'id_periode', 'RESTRICT', 'CASCADE', 'fk_kp_periode');
        $this->forge->addForeignKey('created_by_guru', 'guru', 'id_guru', 'SET NULL', 'CASCADE', 'fk_kp_guru');
        $this->forge->createTable('kegiatan_periode', true, $this->tableAttributes);
    }

    private function createSpkKonfigurasiSawTable(): void
    {
        if ($this->db->tableExists('spk_konfigurasi_saw')) {
            return;
        }

        $this->forge->addField([
            'id_konfigurasi' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'kode_versi' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => false,
            ],
            'nama_konfigurasi' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => false,
            ],
            'id_periode' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'status_validasi' => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'tervalidasi', 'arsip'],
                'default'    => 'draft',
                'null'       => false,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ],
            'catatan_validasi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'divalidasi_oleh_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'divalidasi_pada' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_by_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'updated_by_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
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

        $this->forge->addPrimaryKey('id_konfigurasi');
        $this->forge->addUniqueKey('kode_versi', 'uq_spk_kode_versi');
        $this->forge->addKey(['status_validasi', 'is_active'], false, false, 'idx_spk_konfig_status');
        $this->forge->addKey('id_periode', false, false, 'idx_spk_konfig_periode');
        $this->forge->addForeignKey('id_periode', 'periode_penilaian', 'id_periode', 'SET NULL', 'CASCADE', 'fk_spk_konfig_periode');
        $this->forge->addForeignKey('divalidasi_oleh_guru', 'guru', 'id_guru', 'SET NULL', 'CASCADE', 'fk_spk_konfig_val_guru');
        $this->forge->addForeignKey('created_by_guru', 'guru', 'id_guru', 'SET NULL', 'CASCADE', 'fk_spk_konfig_crt_guru');
        $this->forge->addForeignKey('updated_by_guru', 'guru', 'id_guru', 'SET NULL', 'CASCADE', 'fk_spk_konfig_upd_guru');
        $this->forge->createTable('spk_konfigurasi_saw', true, $this->tableAttributes);
    }

    private function createSpkKriteriaTable(): void
    {
        if ($this->db->tableExists('spk_kriteria')) {
            return;
        }

        $this->forge->addField([
            'id_kriteria' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'id_konfigurasi' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'kode_kriteria' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'nama_kriteria' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => false,
            ],
            'jenis_kriteria' => [
                'type'       => 'ENUM',
                'constraint' => ['benefit', 'cost'],
                'default'    => 'benefit',
                'null'       => false,
            ],
            'bobot_persen' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => false,
            ],
            'sumber_nilai' => [
                'type'       => 'ENUM',
                'constraint' => ['pemetaan_skor_anak', 'manual_alternatif'],
                'default'    => 'manual_alternatif',
                'null'       => false,
            ],
            'skala_min' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => '1.00',
                'null'       => false,
            ],
            'skala_max' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => '5.00',
                'null'       => false,
            ],
            'keterangan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'panduan_penilaian' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'urutan' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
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

        $this->forge->addPrimaryKey('id_kriteria');
        $this->forge->addUniqueKey(['id_konfigurasi', 'kode_kriteria'], 'uq_konfig_kode_kriteria');
        $this->forge->addKey(['id_konfigurasi', 'is_active'], false, false, 'idx_spk_kriteria_aktif');
        $this->forge->addForeignKey('id_konfigurasi', 'spk_konfigurasi_saw', 'id_konfigurasi', 'CASCADE', 'CASCADE', 'fk_spk_kriteria_konfig');
        $this->forge->createTable('spk_kriteria', true, $this->tableAttributes);
    }

    private function createSpkPemetaanSkorTable(): void
    {
        if ($this->db->tableExists('spk_pemetaan_skor')) {
            return;
        }

        $this->forge->addField([
            'id_pemetaan' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'id_konfigurasi' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_aspek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'tingkat_kesulitan' => [
                'type'       => 'ENUM',
                'constraint' => ['mudah', 'sedang', 'sulit'],
                'null'       => false,
            ],
            'skor_min' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => false,
            ],
            'skor_max' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => false,
            ],
            'nilai_kesesuaian' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => false,
            ],
            'label_kategori' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => false,
            ],
            'dasar_pedagogis' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
            ],
            'updated_by_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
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

        $this->forge->addPrimaryKey('id_pemetaan');
        $this->forge->addKey(['id_konfigurasi', 'id_aspek', 'tingkat_kesulitan', 'is_active'], false, false, 'idx_pemetaan_lookup');
        $this->forge->addForeignKey('id_konfigurasi', 'spk_konfigurasi_saw', 'id_konfigurasi', 'CASCADE', 'CASCADE', 'fk_pemetaan_konfig');
        $this->forge->addForeignKey('id_aspek', 'ref_aspek_perkembangan', 'id_aspek', 'CASCADE', 'CASCADE', 'fk_pemetaan_aspek');
        $this->forge->addForeignKey('updated_by_guru', 'guru', 'id_guru', 'SET NULL', 'CASCADE', 'fk_pemetaan_guru');
        $this->forge->createTable('spk_pemetaan_skor', true, $this->tableAttributes);
    }

    private function createSpkAlternatifNilaiTable(): void
    {
        if ($this->db->tableExists('spk_alternatif_nilai')) {
            return;
        }

        $this->forge->addField([
            'id_nilai_alternatif' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'id_kegiatan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_aspek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_kriteria' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'nilai' => [
                'type'       => 'DECIMAL',
                'constraint' => '6,2',
                'null'       => false,
            ],
            'catatan_penilaian' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'dinilai_oleh_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'updated_by_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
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

        $this->forge->addPrimaryKey('id_nilai_alternatif');
        $this->forge->addUniqueKey(['id_kegiatan', 'id_aspek', 'id_kriteria'], 'uq_alt_keg_aspek_krit');
        $this->forge->addKey('id_kriteria', false, false, 'idx_alt_kriteria');
        $this->forge->addForeignKey('id_kegiatan', 'kegiatan', 'id_kegiatan', 'CASCADE', 'CASCADE', 'fk_alt_kegiatan');
        $this->forge->addForeignKey('id_aspek', 'ref_aspek_perkembangan', 'id_aspek', 'CASCADE', 'CASCADE', 'fk_alt_aspek');
        $this->forge->addForeignKey('id_kriteria', 'spk_kriteria', 'id_kriteria', 'CASCADE', 'CASCADE', 'fk_alt_kriteria');
        $this->forge->addForeignKey('dinilai_oleh_guru', 'guru', 'id_guru', 'SET NULL', 'CASCADE', 'fk_alt_crt_guru');
        $this->forge->addForeignKey('updated_by_guru', 'guru', 'id_guru', 'SET NULL', 'CASCADE', 'fk_alt_upd_guru');
        $this->forge->createTable('spk_alternatif_nilai', true, $this->tableAttributes);
    }

    private function createSpkPerhitunganTable(): void
    {
        if ($this->db->tableExists('spk_perhitungan')) {
            return;
        }

        $this->forge->addField([
            'id_perhitungan' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'kode_perhitungan' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'id_anak' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_penilaian' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'versi_penilaian' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'id_periode' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_konfigurasi' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'kode_versi_konfigurasi' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'pemicu' => [
                'type'       => 'ENUM',
                'constraint' => ['auto_modul3', 'manual_guru', 'hitung_ulang_guru'],
                'default'    => 'manual_guru',
                'null'       => false,
            ],
            'status_perhitungan' => [
                'type'       => 'ENUM',
                'constraint' => ['selesai', 'sebagian', 'terkendala'],
                'default'    => 'selesai',
                'null'       => false,
            ],
            'is_latest' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
            ],
            'nama_anak_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'nama_kelas_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'nama_periode_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'tahun_ajaran_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'semester_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'kriteria_bobot_snapshot_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'pemetaan_skor_snapshot_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'ringkasan_catatan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'dihitung_oleh_guru' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'nama_guru_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'dihitung_pada' => [
                'type' => 'DATETIME',
                'null' => false,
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

        $this->forge->addPrimaryKey('id_perhitungan');
        $this->forge->addUniqueKey('kode_perhitungan', 'uq_spk_kode_perhitungan');
        $this->forge->addKey(['id_anak', 'id_periode', 'is_latest'], false, false, 'idx_spk_anak_periode_latest');
        $this->forge->addKey('id_penilaian', false, false, 'idx_spk_perhitungan_penilaian');
        $this->forge->addKey('dihitung_pada', false, false, 'idx_spk_perhitungan_waktu');
        $this->forge->addForeignKey('id_anak', 'anak', 'id_anak', 'RESTRICT', 'CASCADE', 'fk_spk_hitung_anak');
        $this->forge->addForeignKey('id_penilaian', 'penilaian_umum_header', 'id_penilaian', 'RESTRICT', 'CASCADE', 'fk_spk_hitung_penilaian');
        $this->forge->addForeignKey('id_periode', 'periode_penilaian', 'id_periode', 'RESTRICT', 'CASCADE', 'fk_spk_hitung_periode');
        $this->forge->addForeignKey('id_konfigurasi', 'spk_konfigurasi_saw', 'id_konfigurasi', 'RESTRICT', 'CASCADE', 'fk_spk_hitung_konfig');
        $this->forge->addForeignKey('dihitung_oleh_guru', 'guru', 'id_guru', 'SET NULL', 'CASCADE', 'fk_spk_hitung_guru');
        $this->forge->createTable('spk_perhitungan', true, $this->tableAttributes);
    }

    private function createSpkRekomendasiDetailTable(): void
    {
        if ($this->db->tableExists('spk_rekomendasi_detail')) {
            return;
        }

        $this->forge->addField([
            'id_rekomendasi' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'id_perhitungan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_anak' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_periode' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_penilaian' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_aspek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'kode_aspek_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => false,
            ],
            'nama_aspek_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'urutan_aspek' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'default'    => 1,
                'null'       => false,
            ],
            'skor_perkembangan_anak' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => false,
            ],
            'status_aspek' => [
                'type'       => 'ENUM',
                'constraint' => ['direkomendasikan', 'belum_tersedia', 'seri_perlu_konfirmasi'],
                'default'    => 'belum_tersedia',
                'null'       => false,
            ],
            'id_kegiatan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'nama_kegiatan_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'tingkat_kesulitan_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'deskripsi_kegiatan_snapshot' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'nilai_preferensi' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,6',
                'null'       => true,
            ],
            'jumlah_alternatif_dievaluasi' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
                'null'       => false,
            ],
            'is_tie' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ],
            'tie_kandidat_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'catatan_tie_break' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'alasan_rekomendasi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'rincian_nilai_kriteria_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
        ]);

        $this->forge->addPrimaryKey('id_rekomendasi');
        $this->forge->addUniqueKey(['id_perhitungan', 'id_aspek'], 'uq_spk_perhitungan_aspek');
        $this->forge->addKey(['id_anak', 'id_periode'], false, false, 'idx_spk_rek_anak_periode');
        $this->forge->addKey('id_kegiatan', false, false, 'idx_spk_rek_kegiatan');
        $this->forge->addForeignKey('id_perhitungan', 'spk_perhitungan', 'id_perhitungan', 'RESTRICT', 'CASCADE', 'fk_spk_rek_perhitungan');
        $this->forge->addForeignKey('id_anak', 'anak', 'id_anak', 'RESTRICT', 'CASCADE', 'fk_spk_rek_anak');
        $this->forge->addForeignKey('id_periode', 'periode_penilaian', 'id_periode', 'RESTRICT', 'CASCADE', 'fk_spk_rek_periode');
        $this->forge->addForeignKey('id_penilaian', 'penilaian_umum_header', 'id_penilaian', 'RESTRICT', 'CASCADE', 'fk_spk_rek_penilaian');
        $this->forge->addForeignKey('id_aspek', 'ref_aspek_perkembangan', 'id_aspek', 'RESTRICT', 'CASCADE', 'fk_spk_rek_aspek');
        $this->forge->addForeignKey('id_kegiatan', 'kegiatan', 'id_kegiatan', 'RESTRICT', 'CASCADE', 'fk_spk_rek_kegiatan');
        $this->forge->createTable('spk_rekomendasi_detail', true, $this->tableAttributes);
    }

    private function createSpkPerhitunganAlternatifTable(): void
    {
        if ($this->db->tableExists('spk_perhitungan_alternatif')) {
            return;
        }

        $this->forge->addField([
            'id_alt_hasil' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'id_perhitungan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_rekomendasi' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_aspek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'id_kegiatan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'nama_kegiatan_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'tingkat_kesulitan_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'bobot_relevansi_aspek' => [
                'type'       => 'DECIMAL',
                'constraint' => '4,2',
                'default'    => '1.00',
                'null'       => false,
            ],
            'status_kelengkapan' => [
                'type'       => 'ENUM',
                'constraint' => ['lengkap', 'tidak_lengkap'],
                'default'    => 'lengkap',
                'null'       => false,
            ],
            'kriteria_kurang_json' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'nilai_awal_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'nilai_normalisasi_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'kontribusi_bobot_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'nilai_preferensi' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,6',
                'null'       => true,
            ],
            'peringkat_aspek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'is_terpilih' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
        ]);

        $this->forge->addPrimaryKey('id_alt_hasil');
        $this->forge->addKey(['id_perhitungan', 'id_aspek'], false, false, 'idx_spk_alt_perhitungan_aspek');
        $this->forge->addKey('id_rekomendasi', false, false, 'idx_spk_alt_rekomendasi');
        $this->forge->addKey('id_kegiatan', false, false, 'idx_spk_alt_kegiatan');
        $this->forge->addForeignKey('id_perhitungan', 'spk_perhitungan', 'id_perhitungan', 'RESTRICT', 'CASCADE', 'fk_spk_alt_perhitungan');
        $this->forge->addForeignKey('id_rekomendasi', 'spk_rekomendasi_detail', 'id_rekomendasi', 'RESTRICT', 'CASCADE', 'fk_spk_alt_rekomendasi');
        $this->forge->addForeignKey('id_aspek', 'ref_aspek_perkembangan', 'id_aspek', 'RESTRICT', 'CASCADE', 'fk_spk_alt_aspek');
        $this->forge->addForeignKey('id_kegiatan', 'kegiatan', 'id_kegiatan', 'RESTRICT', 'CASCADE', 'fk_spk_alt_kegiatan');
        $this->forge->createTable('spk_perhitungan_alternatif', true, $this->tableAttributes);
    }
}

