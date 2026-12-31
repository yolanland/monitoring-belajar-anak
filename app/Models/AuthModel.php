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
     * Normalisasi nomor telepon Indonesia agar format +62 / 62 / 0 / spasi / strip cocok semua.
     */
    private function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', trim($raw));
        if ($digits === '' || $digits === null) {
            return '';
        }
        if (str_starts_with($digits, '62') && strlen($digits) >= 10) {
            return '0' . substr($digits, 2);
        }
        return $digits;
    }

    /**
     * Cek apakah input berbentuk nomor telepon (hanya angka, +, spasi, strip, kurung, min 8 digit).
     */
    private function looksLikePhone(string $input): bool
    {
        $trimmed = trim($input);
        if ($trimmed === '' || ! preg_match('/^[0-9+\-\s().]+$/', $trimmed)) {
            return false;
        }
        $norm = $this->normalizePhone($trimmed);
        return strlen($norm) >= 8 && strlen($norm) <= 15;
    }

    /**
     * Cari seluruh kandidat akun yang cocok dengan username ATAU nomor telepon
     * untuk keperluan autentikasi login (menangani kasus nomor HP yang sama pada kakak-adik).
     *
     * @return list<array<string, mixed>>
     */
    public function findCandidatesForLogin(string $input, ?string $role = null): array
    {
        $candidates = [];

        // 1. Cek kecocokan username terlebih dahulu (prioritas utama)
        $byUsername = $this->findUser($input, $role);
        if ($byUsername !== null) {
            $candidates[] = $byUsername;
            return $candidates;
        }

        // 2. Jika input berbentuk nomor telepon, cari di guru.no_hp dan orang_tua.no_hp
        if (! $this->looksLikePhone($input)) {
            return [];
        }

        $targetPhone = $this->normalizePhone($input);

        if (($role === null || $role === 'admin') && $this->db->fieldExists('no_hp', 'admin')) {
            $adminRows = $this->db->table('admin')
                ->where('no_hp IS NOT NULL', null, false)
                ->where('no_hp !=', '')
                ->get()
                ->getResultArray();

            foreach ($adminRows as $adm) {
                if ($this->normalizePhone((string) ($adm['no_hp'] ?? '')) === $targetPhone) {
                    $candidates[] = [
                        'id'                   => $adm['id_admin'],
                        'id_col'               => 'id_admin',
                        'tabel'                => 'admin',
                        'role'                 => 'admin',
                        'username'             => $adm['username'],
                        'nama'                 => $adm['nama'] ?? 'Admin',
                        'foto'                 => $adm['foto'] ?? null,
                        'password'             => $adm['password'],
                        'must_change_password' => (int) ($adm['must_change_password'] ?? 0),
                        'id_ortu'              => null,
                    ];
                }
            }
        }

        if ($role === null || $role === 'guru') {
            $guruRows = $this->db->table('guru')
                ->where('no_hp IS NOT NULL', null, false)
                ->where('no_hp !=', '')
                ->get()
                ->getResultArray();

            foreach ($guruRows as $guru) {
                if ($this->normalizePhone((string) ($guru['no_hp'] ?? '')) === $targetPhone) {
                    $candidates[] = [
                        'id'                   => $guru['id_guru'],
                        'id_col'               => 'id_guru',
                        'tabel'                => 'guru',
                        'role'                 => 'guru',
                        'username'             => $guru['username'],
                        'nama'                 => $guru['nama'] ?? 'Guru',
                        'foto'                 => $guru['foto'] ?? null,
                        'password'             => $guru['password'],
                        'must_change_password' => (int) ($guru['must_change_password'] ?? 0),
                        'id_ortu'              => null,
                    ];
                }
            }
        }

        if ($role === null || $role === 'orangtua') {
            $anakRows = $this->db->table('anak a')
                ->select('a.*, ot.no_hp AS no_hp_ortu')
                ->join('orang_tua ot', 'ot.id_ortu = a.id_ortu', 'inner')
                ->where('ot.no_hp IS NOT NULL', null, false)
                ->where('ot.no_hp !=', '')
                ->orderBy("FIELD(a.status, 'aktif', 'lulus', 'keluar')", '', false)
                ->orderBy('a.id_anak', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($anakRows as $anak) {
                if ($this->normalizePhone((string) ($anak['no_hp_ortu'] ?? '')) === $targetPhone) {
                    $candidates[] = [
                        'id'                   => $anak['id_anak'],
                        'id_col'               => 'id_anak',
                        'tabel'                => 'anak',
                        'role'                 => 'orangtua',
                        'username'             => $anak['username'],
                        'nama'                 => $anak['nama_anak'] ?? 'Orang Tua',
                        'foto'                 => $anak['foto'] ?? null,
                        'password'             => $anak['password'],
                        'must_change_password' => (int) ($anak['must_change_password'] ?? 0),
                        'id_ortu'              => $anak['id_ortu'] ?? null,
                    ];
                }
            }
        }

        return $candidates;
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
            'id'                   => $admin['id_admin'],
            'id_col'               => 'id_admin',
            'tabel'                => 'admin',
            'role'                 => 'admin',
            'username'             => $admin['username'],
            'nama'                 => $admin['nama'] ?? 'Admin',
            'foto'                 => $admin['foto'] ?? null,
            'password'             => $admin['password'],
            'must_change_password' => (int) ($admin['must_change_password'] ?? 0),
            'id_ortu'              => null,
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
            'id'                   => $guru['id_guru'],
            'id_col'               => 'id_guru',
            'tabel'                => 'guru',
            'role'                 => 'guru',
            'username'             => $guru['username'],
            'nama'                 => $guru['nama'] ?? 'Guru',
            'foto'                 => $guru['foto'] ?? null,
            'password'             => $guru['password'],
            'must_change_password' => (int) ($guru['must_change_password'] ?? 0),
            'id_ortu'              => null,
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
            'id'                   => $anak['id_anak'],
            'id_col'               => 'id_anak',
            'tabel'                => 'anak',
            'role'                 => 'orangtua',
            'username'             => $anak['username'],
            'nama'                 => $anak['nama_anak'] ?? 'Orang Tua',
            'foto'                 => $anak['foto'] ?? null,
            'password'             => $anak['password'],
            'must_change_password' => (int) ($anak['must_change_password'] ?? 0),
            'id_ortu'              => $anak['id_ortu'] ?? null,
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
