<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * AuthModel — Multi-tabel Authentication
 *
 * Mendukung pencarian berdasarkan role spesifik (admin / guru / orangtua via tabel anak)
 * sebagaimana sistem legacy, maupun auto-detect berurutan (admin → guru → anak).
 */
class AuthModel extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    /**
     * Cari user berdasarkan username (atau email) dan opsional role.
     *
     * @param string      $input Username atau email
     * @param string|null $role  'admin' | 'guru' | 'orangtua' | null
     * @return array<string, mixed>|null
     */
    public function findUser(string $input, ?string $role = null): ?array
    {
        // Jika role ditentukan secara eksplisit (seperti form login legacy)
        if ($role === 'admin') {
            return $this->findAdmin($input);
        }
        if ($role === 'guru') {
            return $this->findGuru($input);
        }
        if ($role === 'orangtua') {
            return $this->findAnak($input);
        }

        // Fallback auto-detect: admin → guru → anak
        return $this->findAdmin($input)
            ?? $this->findGuru($input)
            ?? $this->findAnak($input);
    }

    private function findAdmin(string $input): ?array
    {
        $admin = $this->db->table('admin')
            ->where('username', $input)
            ->get()->getRowArray();

        if (! $admin) {
            return null;
        }

        return [
            'id'       => $admin['id_admin'],
            'id_col'   => 'id_admin',
            'tabel'    => 'admin',
            'role'     => 'admin',
            'username' => $admin['username'],
            'nama'     => $admin['nama'] ?? 'Admin',
            'foto'     => $admin['foto'] ?? null,
            'password' => $admin['password'],
            'id_ortu'  => null,
        ];
    }

    private function findGuru(string $input): ?array
    {
        $guru = $this->db->table('guru')
            ->where('username', $input)
            ->get()->getRowArray();

        if (! $guru) {
            return null;
        }

        return [
            'id'       => $guru['id_guru'],
            'id_col'   => 'id_guru',
            'tabel'    => 'guru',
            'role'     => 'guru',
            'username' => $guru['username'],
            'nama'     => $guru['nama'] ?? 'Guru',
            'foto'     => $guru['foto'] ?? null,
            'password' => $guru['password'],
            'id_ortu'  => null,
        ];
    }

    private function findAnak(string $input): ?array
    {
        $anak = $this->db->table('anak')
            ->where('username', $input)
            ->get()->getRowArray();

        if (! $anak) {
            return null;
        }

        return [
            'id'       => $anak['id_anak'],
            'id_col'   => 'id_anak',
            'tabel'    => 'anak',
            'role'     => 'orangtua',
            'username' => $anak['username'],
            'nama'     => $anak['nama_anak'] ?? 'Orang Tua',
            'foto'     => $anak['foto'] ?? null,
            'password' => $anak['password'],
            'id_ortu'  => $anak['id_ortu'] ?? null,
        ];
    }

    /**
     * Update password di tabel yang sesuai.
     */
    public function updatePassword(string $tabel, string $idCol, int $id, string $hash): bool
    {
        $allowedTables = ['admin', 'guru', 'anak'];
        $allowedCols   = ['id_admin', 'id_guru', 'id_anak'];

        if (! in_array($tabel, $allowedTables, true) || ! in_array($idCol, $allowedCols, true)) {
            return false;
        }

        return $this->db->table($tabel)
            ->where($idCol, $id)
            ->update(['password' => $hash]);
    }

    /**
     * Ambil data anak beserta orang tua berdasarkan id_anak.
     */
    public function getAnakWithOrtu(int $idAnak): ?array
    {
        return $this->db->table('anak a')
            ->select('a.*, ot.nama_ortu, ot.nama_ayah, ot.nama_ibu, ot.no_hp, ot.alamat')
            ->join('orang_tua ot', 'ot.id_ortu = a.id_ortu', 'left')
            ->where('a.id_anak', $idAnak)
            ->get()->getRowArray();
    }
}
