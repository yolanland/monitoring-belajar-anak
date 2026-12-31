<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: AddSecuritySessionsAndPasswordReset
 *
 * Penambahan tabel & kolom keamanan (additive & idempotent, tanpa mengubah data eksisting):
 * 1. `user_sessions`            : Pelacakan sesi aktif, sliding idle timeout (30 menit),
 *                                 absolute timeout (12 jam), dan pencabutan sesi (revocation).
 * 2. `password_reset_requests`  : Tiket pengajuan Lupa Password dari Guru & Orang Tua
 *                                 untuk diverifikasi dan disetujui Admin (Opsi B).
 * 3. Kolom `must_change_password` pada `admin`, `guru`, dan `anak` untuk memaksa
 *    pengguna membuat password baru setelah login menggunakan password sementara dari Admin.
 */
class AddSecuritySessionsAndPasswordReset extends Migration
{
    /** @var array<string, string> */
    private array $tableAttributes = [
        'ENGINE' => 'InnoDB',
    ];

    public function up(): void
    {
        $this->createUserSessionsTable();
        $this->createPasswordResetRequestsTable();
        $this->addMustChangePasswordColumns();
    }

    public function down(): void
    {
        $this->forge->dropTable('password_reset_requests', true);
        $this->forge->dropTable('user_sessions', true);

        foreach (['admin', 'guru', 'anak'] as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('must_change_password', $table)) {
                $this->forge->dropColumn($table, 'must_change_password');
            }
        }
    }

    private function createUserSessionsTable(): void
    {
        if ($this->db->tableExists('user_sessions')) {
            return;
        }

        $this->forge->addField([
            'id_session' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'session_jti' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'user_role' => [
                'type'       => 'ENUM',
                'constraint' => ['admin', 'guru', 'orangtua'],
                'null'       => false,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'username' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'last_activity' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'expires_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'is_revoked' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ],
            'revoked_reason' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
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

        $this->forge->addPrimaryKey('id_session');
        $this->forge->addUniqueKey('session_jti', 'uq_user_sessions_jti');
        $this->forge->addKey(['user_role', 'user_id', 'is_revoked'], false, false, 'idx_user_sessions_actor');
        $this->forge->addKey('expires_at', false, false, 'idx_user_sessions_exp');
        $this->forge->createTable('user_sessions', true, $this->tableAttributes);
    }

    private function createPasswordResetRequestsTable(): void
    {
        if ($this->db->tableExists('password_reset_requests')) {
            return;
        }

        $this->forge->addField([
            'id_request' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'role' => [
                'type'       => 'ENUM',
                'constraint' => ['guru', 'orangtua'],
                'null'       => false,
            ],
            'target_user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'username_input' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'nama_input' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'no_hp_input' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => false,
            ],
            'catatan_pemohon' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['menunggu', 'disetujui', 'ditolak'],
                'default'    => 'menunggu',
                'null'       => false,
            ],
            'catatan_admin' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'diproses_oleh_admin' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'diproses_pada' => [
                'type' => 'DATETIME',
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

        $this->forge->addPrimaryKey('id_request');
        $this->forge->addKey('status', false, false, 'idx_prr_status');
        $this->forge->addKey(['role', 'target_user_id', 'status'], false, false, 'idx_prr_target');
        $this->forge->addForeignKey('diproses_oleh_admin', 'admin', 'id_admin', 'SET NULL', 'CASCADE', 'fk_prr_admin');
        $this->forge->createTable('password_reset_requests', true, $this->tableAttributes);
    }

    private function addMustChangePasswordColumns(): void
    {
        foreach (['admin', 'guru', 'anak'] as $table) {
            if ($this->db->tableExists($table) && ! $this->db->fieldExists('must_change_password', $table)) {
                $this->forge->addColumn($table, [
                    'must_change_password' => [
                        'type'       => 'TINYINT',
                        'constraint' => 1,
                        'default'    => 0,
                        'null'       => false,
                        'after'      => 'password',
                    ],
                ]);
            }
        }
    }
}
