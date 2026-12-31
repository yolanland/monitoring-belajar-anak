<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

/**
 * PasswordResetRequestModel
 *
 * Mengelola permintaan Lupa Password (Opsi B — Admin-Assisted Reset):
 * 1. Guru atau Orang Tua mengajukan permintaan reset dari halaman Login.
 * 2. Admin memverifikasi identitas dan menyetujui (generate password sementara acak 8 karakter
 *    ter-hash Bcrypt + flag `must_change_password = 1` + cabut semua sesi aktif lama) atau menolak.
 * 3. Saat pengguna login menggunakan password sementara, sistem mewajibkan pembuatan password baru.
 */
class PasswordResetRequestModel
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function isTableReady(): bool
    {
        return $this->db->tableExists('password_reset_requests');
    }

    /**
     * Hitung jumlah permintaan reset yang masih berstatus `menunggu`.
     */
    public function countPending(): int
    {
        if (! $this->isTableReady()) {
            return 0;
        }

        return (int) $this->db->table('password_reset_requests')
            ->where('status', 'menunggu')
            ->countAllResults();
    }

    /**
     * Ajukan permintaan reset password baru dari halaman Login (Guru atau Orang Tua).
     *
     * @return array{success: bool, message: string, code?: int}
     */
    public function submitRequest(
        string $role,
        string $usernameInput,
        string $noHpInput,
        ?string $namaInput = null,
        ?string $catatanPemohon = null
    ): array {
        if (! $this->isTableReady()) {
            return [
                'success' => false,
                'code'    => 500,
                'message' => 'Tabel permintaan reset password belum tersedia.',
            ];
        }

        $role           = strtolower(trim($role));
        $usernameInput  = trim($usernameInput);
        $noHpInput      = trim($noHpInput);
        $namaInput      = $namaInput !== null ? trim($namaInput) : '';
        $catatanPemohon = $catatanPemohon !== null ? trim($catatanPemohon) : '';

        if ($role !== '' && ! in_array($role, ['guru', 'orangtua'], true)) {
            return [
                'success' => false,
                'code'    => 422,
                'message' => 'Peran akun tidak valid.',
            ];
        }
        if ($usernameInput === '' || strlen($usernameInput) < 2) {
            return [
                'success' => false,
                'code'    => 422,
                'message' => 'Username atau nama akun wajib diisi.',
            ];
        }
        if ($noHpInput === '' || strlen($noHpInput) < 8) {
            return [
                'success' => false,
                'code'    => 422,
                'message' => 'Nomor HP aktif wajib diisi (minimal 8 digit) untuk verifikasi Admin.',
            ];
        }

        // Cari kecocokan akun di tabel guru atau anak (orangtua).
        // Jika peran tidak dikirim dari form, deteksi otomatis berdasarkan data akun sekolah.
        if ($role === 'guru' || $role === 'orangtua') {
            $matched      = $this->resolveTargetAccount($role, $usernameInput, $namaInput);
            $resolvedRole = $role;
        } else {
            $autoDetected = $this->resolveTargetAccountAuto($usernameInput, $namaInput, $noHpInput);
            $matched      = $autoDetected['account'];
            $resolvedRole = $autoDetected['role'];
        }
        $targetUserId = $matched ? (int) $matched['id'] : null;

        // Cegah spam permintaan ganda jika masih ada tiket berstatus `menunggu`
        $dupBuilder = $this->db->table('password_reset_requests')
            ->where('status', 'menunggu');

        if ($targetUserId !== null && $targetUserId > 0) {
            $dupBuilder->where('role', $resolvedRole)
                ->where('target_user_id', $targetUserId);
        } else {
            $dupBuilder->where('LOWER(username_input)', strtolower($usernameInput));
        }

        if ($dupBuilder->countAllResults() > 0) {
            return [
                'success' => true,
                'code'    => 200,
                'message' => 'Permintaan reset password Anda sudah tercatat dan sedang menunggu verifikasi Admin sekolah. Silakan hubungi Admin/TU bila membutuhkan bantuan segera.',
            ];
        }

        $nowSql = date('Y-m-d H:i:s');
        $this->db->table('password_reset_requests')->insert([
            'role'            => $resolvedRole,
            'target_user_id'  => $targetUserId,
            'username_input'  => substr($usernameInput, 0, 100),
            'nama_input'      => $namaInput !== '' ? substr($namaInput, 0, 120) : ($matched['nama'] ?? null),
            'no_hp_input'     => substr($noHpInput, 0, 30),
            'catatan_pemohon' => $catatanPemohon !== '' ? substr($catatanPemohon, 0, 255) : null,
            'status'          => 'menunggu',
            'created_at'      => $nowSql,
            'updated_at'      => $nowSql,
        ]);

        // Pesan netral (anti user enumeration) namun tetap ramah dan jelas untuk Guru/Orang Tua
        return [
            'success' => true,
            'code'    => 201,
            'message' => 'Permintaan reset password telah dikirim ke Admin sekolah. Silakan hubungi Admin/TU untuk mendapatkan password sementara Anda.',
        ];
    }

    /**
     * Ambil daftar permintaan reset password lengkap untuk Admin.
     *
     * @return array{requests: list<array<string, mixed>>, counts: array<string, int>}
     */
    public function getListForAdmin(?string $status = null): array
    {
        if (! $this->isTableReady()) {
            return [
                'requests' => [],
                'counts'   => ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0, 'total' => 0],
            ];
        }

        // Hitung ringkasan per status
        $countRows = $this->db->table('password_reset_requests')
            ->select('status, COUNT(*) AS jml')
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $counts = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0, 'total' => 0];
        foreach ($countRows as $cr) {
            $st = (string) ($cr['status'] ?? '');
            $n  = (int) ($cr['jml'] ?? 0);
            if (isset($counts[$st])) {
                $counts[$st] = $n;
            }
            $counts['total'] += $n;
        }

        $builder = $this->db->table('password_reset_requests r')
            ->select('r.*, adm.nama AS nama_admin_pemroses')
            ->join('admin adm', 'r.diproses_oleh_admin = adm.id_admin', 'left');

        if ($status !== null && in_array(strtolower(trim($status)), ['menunggu', 'disetujui', 'ditolak'], true)) {
            $builder->where('r.status', strtolower(trim($status)));
        }

        $rows = $builder
            ->orderBy("FIELD(r.status, 'menunggu', 'disetujui', 'ditolak')", '', false)
            ->orderBy('r.created_at', 'DESC')
            ->orderBy('r.id_request', 'DESC')
            ->get()
            ->getResultArray();

        // Perkaya informasi akun yang cocok agar Admin mudah memverifikasi
        foreach ($rows as &$r) {
            $r['id_request']     = (int) $r['id_request'];
            $r['target_user_id'] = $r['target_user_id'] !== null ? (int) $r['target_user_id'] : null;

            $accountInfo = $this->getAccountInfoById((string) $r['role'], $r['target_user_id']);
            $r['akun_ditemukan']  = $accountInfo !== null;
            $r['nama_akun']       = $accountInfo['nama'] ?? null;
            $r['username_akun']   = $accountInfo['username'] ?? null;
            $r['no_hp_terdaftar'] = $accountInfo['no_hp'] ?? null;
            $r['nama_kelas']      = $accountInfo['nama_kelas'] ?? null;
            $r['nama_ortu']       = $accountInfo['nama_ortu'] ?? null;
        }
        unset($r);

        return [
            'requests' => $rows,
            'counts'   => $counts,
        ];
    }

    /**
     * Admin menyetujui permintaan reset password:
     * - Menghasilkan password sementara acak 8 karakter yang aman
     * - Menyimpan hash Bcrypt & menyalakan `must_change_password = 1`
     * - Mencabut semua sesi aktif lama akun tersebut
     *
     * @return array{success: bool, code?: int, message: string, data?: array<string, mixed>}
     */
    public function approveRequest(int $idRequest, int $idAdmin, ?string $catatanAdmin = null): array
    {
        if (! $this->isTableReady()) {
            return ['success' => false, 'code' => 500, 'message' => 'Tabel permintaan reset password belum tersedia.'];
        }

        $req = $this->db->table('password_reset_requests')
            ->where('id_request', $idRequest)
            ->get()
            ->getRowArray();

        if (! $req) {
            return ['success' => false, 'code' => 404, 'message' => 'Permintaan reset password tidak ditemukan.'];
        }
        if ((string) $req['status'] !== 'menunggu') {
            return ['success' => false, 'code' => 409, 'message' => 'Permintaan reset password ini sudah diproses sebelumnya.'];
        }

        $role         = (string) $req['role'];
        $targetUserId = $req['target_user_id'] !== null ? (int) $req['target_user_id'] : null;

        // Coba cocokkan ulang bila sebelumnya target_user_id belum terisi
        if (! $targetUserId) {
            $matched      = $this->resolveTargetAccount($role, (string) $req['username_input'], (string) ($req['nama_input'] ?? ''));
            $targetUserId = $matched ? (int) $matched['id'] : null;
        }

        $account = $this->getAccountInfoById($role, $targetUserId);
        if (! $account) {
            return [
                'success' => false,
                'code'    => 422,
                'message' => 'Akun pengguna yang cocok dengan permintaan ini tidak ditemukan di database. Silakan tolak permintaan atau ubah password langsung melalui menu Data Guru / Data Anak.',
            ];
        }

        $tempPassword = self::generateTemporaryPassword(8);
        $hashed       = password_hash($tempPassword, PASSWORD_DEFAULT);

        $table = $role === 'guru' ? 'guru' : 'anak';
        $idCol = $role === 'guru' ? 'id_guru' : 'id_anak';

        $updateAccount = ['password' => $hashed];
        if ($this->db->fieldExists('must_change_password', $table)) {
            $updateAccount['must_change_password'] = 1;
        }

        $this->db->table($table)
            ->where($idCol, (int) $account['id'])
            ->update($updateAccount);

        // Cabut seluruh sesi login aktif lama milik akun tersebut
        $sessionModel = new UserSessionModel($this->db);
        $sessionModel->revokeAllForUser($role, (int) $account['id'], 'password_reset_by_admin');

        $nowSql = date('Y-m-d H:i:s');
        $this->db->table('password_reset_requests')
            ->where('id_request', $idRequest)
            ->update([
                'target_user_id'      => (int) $account['id'],
                'status'              => 'disetujui',
                'catatan_admin'       => $catatanAdmin !== null && trim($catatanAdmin) !== '' ? substr(trim($catatanAdmin), 0, 255) : 'Password sementara telah dibuat oleh Admin.',
                'diproses_oleh_admin' => $idAdmin,
                'diproses_pada'       => $nowSql,
                'updated_at'          => $nowSql,
            ]);

        return [
            'success' => true,
            'code'    => 200,
            'message' => 'Permintaan disetujui. Password sementara berhasil dibuat dan akun akan diminta mengganti password saat login berikutnya.',
            'data'    => [
                'id_request'         => $idRequest,
                'role'               => $role,
                'nama_akun'          => $account['nama'],
                'username_akun'      => $account['username'],
                'temporary_password' => $tempPassword,
            ],
        ];
    }

    /**
     * Admin menolak permintaan reset password.
     *
     * @return array{success: bool, code?: int, message: string}
     */
    public function rejectRequest(int $idRequest, int $idAdmin, ?string $catatanAdmin = null): array
    {
        if (! $this->isTableReady()) {
            return ['success' => false, 'code' => 500, 'message' => 'Tabel permintaan reset password belum tersedia.'];
        }

        $req = $this->db->table('password_reset_requests')
            ->where('id_request', $idRequest)
            ->get()
            ->getRowArray();

        if (! $req) {
            return ['success' => false, 'code' => 404, 'message' => 'Permintaan reset password tidak ditemukan.'];
        }
        if ((string) $req['status'] !== 'menunggu') {
            return ['success' => false, 'code' => 409, 'message' => 'Permintaan reset password ini sudah diproses sebelumnya.'];
        }

        $nowSql = date('Y-m-d H:i:s');
        $this->db->table('password_reset_requests')
            ->where('id_request', $idRequest)
            ->update([
                'status'              => 'ditolak',
                'catatan_admin'       => $catatanAdmin !== null && trim($catatanAdmin) !== '' ? substr(trim($catatanAdmin), 0, 255) : 'Permintaan ditolak oleh Admin.',
                'diproses_oleh_admin' => $idAdmin,
                'diproses_pada'       => $nowSql,
                'updated_at'          => $nowSql,
            ]);

        return [
            'success' => true,
            'code'    => 200,
            'message' => 'Permintaan reset password telah ditolak.',
        ];
    }

    /**
     * Generate password sementara acak yang aman dan mudah dibaca (tanpa karakter membingungkan 0/O/1/l/I).
     */
    public static function generateTemporaryPassword(int $length = 8): string
    {
        $upper   = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower   = 'abcdefghjkmnpqrstuvwxyz';
        $digits  = '23456789';
        $all     = $upper . $lower . $digits;
        $chars   = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Acak urutan karakter dengan Fisher-Yates menggunakan random_int
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j         = random_int(0, $i);
            $tmp       = $chars[$i];
            $chars[$i] = $chars[$j];
            $chars[$j] = $tmp;
        }

        return implode('', $chars);
    }

    /**
     * Deteksi peran akun (guru atau orangtua) secara otomatis dari username/nama dan nomor HP.
     *
     * @return array{role: string, account: ?array<string, mixed>}
     */
    private function resolveTargetAccountAuto(string $usernameInput, string $namaInput = '', string $noHpInput = ''): array
    {
        $guruMatch = $this->resolveTargetAccount('guru', $usernameInput, $namaInput);
        $ortuMatch = $this->resolveTargetAccount('orangtua', $usernameInput, $namaInput);

        if ($guruMatch && ! $ortuMatch) {
            return ['role' => 'guru', 'account' => $guruMatch];
        }
        if ($ortuMatch && ! $guruMatch) {
            return ['role' => 'orangtua', 'account' => $ortuMatch];
        }
        if ($guruMatch && $ortuMatch) {
            $cleanHp = preg_replace('/\D+/', '', $noHpInput);
            $guruHp  = preg_replace('/\D+/', '', (string) ($guruMatch['no_hp'] ?? ''));
            $ortuHp  = preg_replace('/\D+/', '', (string) ($ortuMatch['no_hp'] ?? ''));

            if ($cleanHp !== '' && $guruHp !== '' && str_ends_with($guruHp, substr($cleanHp, -8))) {
                return ['role' => 'guru', 'account' => $guruMatch];
            }
            if ($cleanHp !== '' && $ortuHp !== '' && str_ends_with($ortuHp, substr($cleanHp, -8))) {
                return ['role' => 'orangtua', 'account' => $ortuMatch];
            }

            $cleanKey = strtolower(trim($usernameInput));
            if (strtolower($ortuMatch['username']) === $cleanKey && strtolower($guruMatch['username']) !== $cleanKey) {
                return ['role' => 'orangtua', 'account' => $ortuMatch];
            }
            return ['role' => 'guru', 'account' => $guruMatch];
        }

        // Fallback jika nama/username belum cocok: cek nomor HP terdaftar di guru atau orang_tua
        $cleanHp = preg_replace('/\D+/', '', $noHpInput);
        if (strlen($cleanHp) >= 8) {
            $tail = substr($cleanHp, -8);

            $guruRows = $this->db->table('guru')
                ->select('id_guru, username, nama, no_hp')
                ->where('no_hp IS NOT NULL', null, false)
                ->get()
                ->getResultArray();
            foreach ($guruRows as $g) {
                $gHp = preg_replace('/\D+/', '', (string) ($g['no_hp'] ?? ''));
                if ($gHp !== '' && str_ends_with($gHp, $tail)) {
                    return [
                        'role'    => 'guru',
                        'account' => [
                            'id'       => (int) $g['id_guru'],
                            'username' => (string) $g['username'],
                            'nama'     => (string) $g['nama'],
                            'no_hp'    => (string) ($g['no_hp'] ?? ''),
                        ],
                    ];
                }
            }
        }

        // Tidak ditemukan di kedua tabel (nilai enum default aman, target_user_id = null)
        return ['role' => 'orangtua', 'account' => null];
    }

    /**
     * Cari akun guru atau anak (orangtua) berdasarkan username atau nama.
     *
     * @return ?array<string, mixed>
     */
    private function resolveTargetAccount(string $role, string $usernameInput, string $namaInput = ''): ?array
    {
        $cleanKey = strtolower(trim($usernameInput));
        $cleanNama = strtolower(trim($namaInput));

        if ($role === 'guru') {
            $row = $this->db->table('guru')
                ->where('LOWER(username)', $cleanKey)
                ->get()
                ->getRowArray();

            if (! $row) {
                $row = $this->db->table('guru')
                    ->where('LOWER(nama)', $cleanKey)
                    ->get()
                    ->getRowArray();
            }
            if (! $row && $cleanNama !== '') {
                $row = $this->db->table('guru')
                    ->where('LOWER(nama)', $cleanNama)
                    ->get()
                    ->getRowArray();
            }

            if (! $row) {
                return null;
            }

            return [
                'id'       => (int) $row['id_guru'],
                'username' => (string) $row['username'],
                'nama'     => (string) $row['nama'],
                'no_hp'    => (string) ($row['no_hp'] ?? ''),
            ];
        }

        // Role orangtua (akun login ada di tabel `anak`)
        $row = $this->db->table('anak a')
            ->select('a.id_anak, a.username, a.nama_anak, k.nama_kelas, ot.nama_ortu, ot.no_hp')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->join('orang_tua ot', 'a.id_ortu = ot.id_ortu', 'left')
            ->where('LOWER(a.username)', $cleanKey)
            ->get()
            ->getRowArray();

        if (! $row) {
            $row = $this->db->table('anak a')
                ->select('a.id_anak, a.username, a.nama_anak, k.nama_kelas, ot.nama_ortu, ot.no_hp')
                ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
                ->join('orang_tua ot', 'a.id_ortu = ot.id_ortu', 'left')
                ->where('LOWER(a.nama_anak)', $cleanKey)
                ->get()
                ->getRowArray();
        }

        if (! $row && $cleanNama !== '') {
            $row = $this->db->table('anak a')
                ->select('a.id_anak, a.username, a.nama_anak, k.nama_kelas, ot.nama_ortu, ot.no_hp')
                ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
                ->join('orang_tua ot', 'a.id_ortu = ot.id_ortu', 'left')
                ->where('LOWER(a.nama_anak)', $cleanNama)
                ->get()
                ->getRowArray();
        }

        if (! $row) {
            return null;
        }

        return [
            'id'         => (int) $row['id_anak'],
            'username'   => (string) $row['username'],
            'nama'       => (string) $row['nama_anak'],
            'no_hp'      => (string) ($row['no_hp'] ?? ''),
            'nama_kelas' => (string) ($row['nama_kelas'] ?? ''),
            'nama_ortu'  => (string) ($row['nama_ortu'] ?? ''),
        ];
    }

    /**
     * Ambil info akun berdasarkan role dan ID.
     *
     * @return ?array<string, mixed>
     */
    private function getAccountInfoById(string $role, ?int $id): ?array
    {
        if (! $id || $id <= 0) {
            return null;
        }

        if ($role === 'guru') {
            $row = $this->db->table('guru')
                ->select('id_guru, username, nama, no_hp')
                ->where('id_guru', $id)
                ->get()
                ->getRowArray();

            if (! $row) {
                return null;
            }

            return [
                'id'         => (int) $row['id_guru'],
                'username'   => (string) $row['username'],
                'nama'       => (string) $row['nama'],
                'no_hp'      => (string) ($row['no_hp'] ?? ''),
                'nama_kelas' => null,
                'nama_ortu'  => null,
            ];
        }

        $row = $this->db->table('anak a')
            ->select('a.id_anak, a.username, a.nama_anak, k.nama_kelas, ot.nama_ortu, ot.no_hp')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->join('orang_tua ot', 'a.id_ortu = ot.id_ortu', 'left')
            ->where('a.id_anak', $id)
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        return [
            'id'         => (int) $row['id_anak'],
            'username'   => (string) $row['username'],
            'nama'       => (string) $row['nama_anak'],
            'no_hp'      => (string) ($row['no_hp'] ?? ''),
            'nama_kelas' => (string) ($row['nama_kelas'] ?? ''),
            'nama_ortu'  => (string) ($row['nama_ortu'] ?? ''),
        ];
    }
}
