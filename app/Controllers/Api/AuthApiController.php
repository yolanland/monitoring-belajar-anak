<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Filters\ApiAuthFilter;
use App\Libraries\JwtHelper;
use App\Models\AuthModel;
use App\Models\PasswordResetRequestModel;
use App\Models\UserSessionModel;
use CodeIgniter\HTTP\ResponseInterface;

class AuthApiController extends BaseController
{
    private function getInput(): array
    {
        try {
            $json = $this->request->getJSON(true);
            if (is_array($json) && ! empty($json)) {
                return $json;
            }
        } catch (\Throwable $e) {
            // Ignore JSON parse exception for multipart/form-data requests
        }

        try {
            $body = (string) $this->request->getBody();
            if ($body !== '') {
                $decoded = json_decode($body, true);
                if (is_array($decoded) && ! empty($decoded)) {
                    return $decoded;
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            $rawPhp = file_get_contents('php://input');
            if (! empty($rawPhp)) {
                $decoded = json_decode($rawPhp, true);
                if (is_array($decoded) && ! empty($decoded)) {
                    return $decoded;
                }
            }
        } catch (\Throwable $e) {
        }

        $post = $this->request->getPost();
        if (is_array($post) && ! empty($post)) {
            return $post;
        }

        if (method_exists($this->request, 'getRawInput')) {
            $raw = $this->request->getRawInput();
            return is_array($raw) ? $raw : [];
        }

        return [];
    }

    private function getFotoUrl(?string $foto, string $role): string
    {
        if (empty($foto) || $foto === 'default-avatar.jpg') {
            return base_url('assets/img/default-avatar.jpg');
        }

        if ($role === 'orangtua' || $role === 'anak') {
            return base_url('assets/img/anak/' . rawurlencode($foto));
        }

        return base_url('assets/img/' . rawurlencode($foto));
    }

    /**
     * POST /api/auth/login
     */
    public function login(): ResponseInterface
    {
        $data  = $this->getInput();
        $input = trim((string) ($data['nama'] ?? $data['username'] ?? $data['username_or_email'] ?? ''));
        $pass  = (string) ($data['password'] ?? '');
        $role  = trim((string) ($data['role'] ?? ''));

        if ($input === '' || $pass === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Username/nomor telepon dan password wajib diisi.',
            ]);
        }

        if ($role !== '' && ! in_array($role, ['admin', 'guru', 'orangtua'], true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Role tidak valid.',
            ]);
        }

        $authModel  = new AuthModel();
        $candidates = $authModel->findCandidatesForLogin($input, $role !== '' ? $role : null);

        if (empty($candidates)) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Username atau nomor telepon tidak ditemukan.',
            ]);
        }

        $matchedUsers = [];
        foreach ($candidates as $cand) {
            $storedPassword = (string) ($cand['password'] ?? '');
            if (password_verify($pass, $storedPassword) || ($pass === $storedPassword)) {
                $matchedUsers[] = $cand;
            }
        }

        if (empty($matchedUsers)) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Password salah.',
            ]);
        }

        if (count($matchedUsers) > 1) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => 'Nomor telepon ini terhubung dengan lebih dari satu akun anak. Silakan login menggunakan username masing-masing anak.',
            ]);
        }

        $user = $matchedUsers[0];

        $foto        = ! empty($user['foto']) ? $user['foto'] : 'default-avatar.jpg';
        $mustChange  = (int) ($user['must_change_password'] ?? 0) === 1;
        $userPayload = [
            'id'                   => (int) $user['id'],
            'role'                 => $user['role'],
            'username'             => $user['username'],
            'nama'                 => $user['nama'],
            'foto'                 => $foto,
            'foto_url'             => $this->getFotoUrl($foto, $user['role']),
            'must_change_password' => $mustChange,
        ];

        if ($user['role'] === 'admin') {
            $userPayload['id_admin'] = (int) $user['id'];
        } elseif ($user['role'] === 'guru') {
            $userPayload['id_guru'] = (int) $user['id'];
        } elseif ($user['role'] === 'orangtua') {
            $userPayload['id_anak'] = (int) $user['id'];
            $userPayload['id_ortu'] = ! empty($user['id_ortu']) ? (int) $user['id_ortu'] : null;
        }

        // Buat sesi aktif sisi server (sliding idle timeout 30 menit + absolute 12 jam)
        $sessionModel = new UserSessionModel();
        $sessionMeta  = $sessionModel->createSession(
            (string) $user['role'],
            (int) $user['id'],
            (string) $user['username'],
            (string) $this->request->getIPAddress(),
            (string) $this->request->getUserAgent()->getAgentString()
        );

        $jwtPayload        = $userPayload;
        $jwtPayload['jti'] = $sessionMeta['jti'];
        $token             = JwtHelper::encode($jwtPayload, UserSessionModel::ABSOLUTE_TIMEOUT_SECONDS);

        // Set CI4 session data so web/export routes work seamlessly
        try {
            $sessionData = [
                'user_id'    => $user['id'],
                'user_role'  => $user['role'],
                'role'       => $user['role'],
                'username'   => $user['username'],
                'user_nama'  => $user['nama'],
                'user_foto'  => $user['foto'],
                'user_tabel' => $user['tabel'],
                'user_idcol' => $user['id_col'],
            ];

            if ($user['role'] === 'admin') {
                $sessionData['id_admin'] = $user['id'];
            } elseif ($user['role'] === 'guru') {
                $sessionData['id_guru'] = $user['id'];
            } elseif ($user['role'] === 'orangtua') {
                $sessionData['id_anak'] = $user['id'];
                $sessionData['id_ortu'] = $user['id_ortu'];
            }

            session()->set($sessionData);
        } catch (\Throwable $e) {
            // Session optional for stateless API calls
        }

        return $this->response->setStatusCode(200)->setJSON([
            'status'       => 'success',
            'message'      => 'Login berhasil',
            'token'        => $token,
            'user'         => $userPayload,
            'session_meta' => [
                'idle_timeout_minutes'   => UserSessionModel::IDLE_TIMEOUT_MINUTES,
                'absolute_timeout_hours' => (int) (UserSessionModel::ABSOLUTE_TIMEOUT_SECONDS / 3600),
                'expires_at'             => $sessionMeta['expires_at'],
            ],
        ]);
    }

    /**
     * GET /api/auth/me
     */
    public function me(): ResponseInterface
    {
        $currentUser = ApiAuthFilter::$currentUser;
        if (! $currentUser || empty($currentUser['id']) || empty($currentUser['role'])) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Unauthorized: Silakan login terlebih dahulu.',
            ]);
        }

        $db   = \Config\Database::connect();
        $id   = (int) $currentUser['id'];
        $role = (string) $currentUser['role'];

        if ($role === 'admin') {
            $row = $db->table('admin')->where('id_admin', $id)->get()->getRowArray();
            if (! $row) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'User admin tidak ditemukan.',
                ]);
            }
            unset($row['password']);
            $foto            = ! empty($row['foto']) ? $row['foto'] : 'default-avatar.jpg';
            $row['id']                   = (int) $row['id_admin'];
            $row['id_admin']             = (int) $row['id_admin'];
            $row['role']                 = 'admin';
            $row['foto']                 = $foto;
            $row['foto_url']             = $this->getFotoUrl($foto, 'admin');
            $row['must_change_password'] = (int) ($row['must_change_password'] ?? 0) === 1;

            return $this->response->setStatusCode(200)->setJSON([
                'status'               => 'success',
                'user'                 => $row,
                'data'                 => $row,
                'idle_timeout_minutes' => UserSessionModel::IDLE_TIMEOUT_MINUTES,
            ]);
        }

        if ($role === 'guru') {
            $row = $db->table('guru')->where('id_guru', $id)->get()->getRowArray();
            if (! $row) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'User guru tidak ditemukan.',
                ]);
            }
            unset($row['password']);
            $foto                        = ! empty($row['foto']) ? $row['foto'] : 'default-avatar.jpg';
            $row['id']                   = (int) $row['id_guru'];
            $row['id_guru']              = (int) $row['id_guru'];
            $row['role']                 = 'guru';
            $row['foto']                 = $foto;
            $row['foto_url']             = $this->getFotoUrl($foto, 'guru');
            $row['must_change_password'] = (int) ($row['must_change_password'] ?? 0) === 1;

            return $this->response->setStatusCode(200)->setJSON([
                'status'               => 'success',
                'user'                 => $row,
                'data'                 => $row,
                'idle_timeout_minutes' => UserSessionModel::IDLE_TIMEOUT_MINUTES,
            ]);
        }

        if ($role === 'orangtua') {
            $row = $db->table('anak a')
                ->select('a.*, k.nama_kelas, ot.nama_ortu, ot.no_hp, ot.alamat')
                ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
                ->join('orang_tua ot', 'a.id_ortu = ot.id_ortu', 'left')
                ->where('a.id_anak', $id)
                ->get()
                ->getRowArray();

            if (! $row) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'Data anak/orang tua tidak ditemukan.',
                ]);
            }
            unset($row['password']);
            $foto                        = ! empty($row['foto']) ? $row['foto'] : 'default-avatar.jpg';
            $row['id']                   = (int) $row['id_anak'];
            $row['id_anak']              = (int) $row['id_anak'];
            $row['id_ortu']              = ! empty($row['id_ortu']) ? (int) $row['id_ortu'] : null;
            $row['role']                 = 'orangtua';
            $row['nama']                 = $row['nama_anak'] ?? 'Orang Tua';
            $row['foto']                 = $foto;
            $row['foto_url']             = $this->getFotoUrl($foto, 'orangtua');
            $row['must_change_password'] = (int) ($row['must_change_password'] ?? 0) === 1;

            return $this->response->setStatusCode(200)->setJSON([
                'status'               => 'success',
                'user'                 => $row,
                'data'                 => $row,
                'idle_timeout_minutes' => UserSessionModel::IDLE_TIMEOUT_MINUTES,
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => 'Role tidak dikenali.',
        ]);
    }

    /**
     * GET /api/auth/app-info
     * Informasi publik aplikasi & logo permanen
     */
    public function appInfo(): ResponseInterface
    {
        $db = \Config\Database::connect();
        $settings = [];
        try {
            $rows = $db->table('settings')->get()->getResultArray();
            foreach ($rows as $r) {
                $settings[$r['key']] = $r['value'];
            }
        } catch (\Throwable $e) {
        }

        $logoUrl = base_url('Logo%20TKA%20PAUDQU%20Nurul%20Yaqin.png');

        return $this->response->setStatusCode(200)->setJSON([
            'status'    => 'success',
            'app_name'  => 'Monitoring Anak TKA PAUDQU Nurul Yaqin',
            'singkatan' => $settings['singkatan'] ?? 'PAUDQU Nurul Yaqin',
            'logo_url'  => $logoUrl,
        ]);
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(): ResponseInterface
    {
        // Cabut sesi JWT aktif di server agar token tidak bisa dipakai ulang
        try {
            $authHeader = $this->request->getHeaderLine('Authorization');
            $token      = null;
            if (preg_match('/Bearer\s+(.+)$/i', $authHeader, $matches)) {
                $token = trim($matches[1]);
            }
            if ($token) {
                $decoded = JwtHelper::decode($token);
                if ($decoded && ! empty($decoded['jti'])) {
                    $input  = $this->getInput();
                    $reason = isset($input['reason']) && $input['reason'] === 'idle_timeout'
                        ? 'idle_timeout'
                        : 'logout';
                    (new UserSessionModel())->revokeByJti((string) $decoded['jti'], $reason);
                }
            }
        } catch (\Throwable $e) {
            // Tetap lanjutkan penghapusan sesi lokal
        }

        try {
            if (session()->has('user_id') || session()->has('role')) {
                session()->destroy();
            }
        } catch (\Throwable $e) {
            // Ignore session errors in stateless mode
        }

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Berhasil logout',
        ]);
    }

    /**
     * POST /api/auth/ping
     * Memperbarui `last_activity` sesi aktif di server (misal saat klik "Lanjutkan Sesi").
     */
    public function ping(): ResponseInterface
    {
        $curr = ApiAuthFilter::$currentUser ?? [];
        if (! empty($curr['jti'])) {
            $check = (new UserSessionModel())->validateAndTouch((string) $curr['jti'], true);
            if (! $check['valid']) {
                return $this->response->setStatusCode(401)->setJSON([
                    'status'  => 'error',
                    'code'    => $check['code'],
                    'message' => $check['message'],
                ]);
            }
        }

        return $this->response->setStatusCode(200)->setJSON([
            'status'               => 'success',
            'message'              => 'Sesi berhasil diperpanjang.',
            'idle_timeout_minutes' => UserSessionModel::IDLE_TIMEOUT_MINUTES,
            'server_time'          => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * POST /api/auth/forgot-password
     * Pengajuan Lupa Password oleh Guru atau Orang Tua (Opsi B — Admin-Assisted Reset).
     */
    public function forgotPassword(): ResponseInterface
    {
        $data          = $this->getInput();
        $role          = (string) ($data['role'] ?? '');
        $usernameInput = (string) ($data['username_atau_nama'] ?? $data['username'] ?? '');
        $namaInput     = isset($data['nama']) ? (string) $data['nama'] : null;
        $noHpInput     = (string) ($data['no_hp'] ?? '');
        $catatan       = isset($data['catatan']) ? (string) $data['catatan'] : null;

        $model = new PasswordResetRequestModel();
        $res   = $model->submitRequest($role, $usernameInput, $noHpInput, $namaInput, $catatan);

        if (! $res['success']) {
            return $this->response->setStatusCode((int) ($res['code'] ?? 422))->setJSON([
                'status'  => 'error',
                'message' => $res['message'],
            ]);
        }

        return $this->response->setStatusCode((int) ($res['code'] ?? 201))->setJSON([
            'status'  => 'success',
            'message' => $res['message'],
        ]);
    }

    /**
     * POST /api/auth/force-change-password
     * Wajib mengganti password sementara dari Admin menjadi password pribadi baru.
     */
    public function forceChangePassword(): ResponseInterface
    {
        $curr = ApiAuthFilter::$currentUser;
        if (! $curr || empty($curr['id']) || empty($curr['role'])) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Unauthorized: Silakan login terlebih dahulu.',
            ]);
        }

        $data        = $this->getInput();
        $newPassword = (string) ($data['new_password'] ?? '');
        $confirmPass = (string) ($data['confirm_password'] ?? '');

        if (strlen($newPassword) < 8) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Password baru minimal harus terdiri dari 8 karakter.',
            ]);
        }
        if ($newPassword !== $confirmPass) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Konfirmasi password baru tidak cocok.',
            ]);
        }

        $role = (string) $curr['role'];
        $id   = (int) $curr['id'];
        $db   = \Config\Database::connect();

        if ($role === 'guru') {
            $table = 'guru';
            $idCol = 'id_guru';
        } elseif ($role === 'orangtua') {
            $table = 'anak';
            $idCol = 'id_anak';
        } elseif ($role === 'admin') {
            $table = 'admin';
            $idCol = 'id_admin';
        } else {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Role akun tidak valid.',
            ]);
        }

        $existing = $db->table($table)->where($idCol, $id)->get()->getRowArray();
        if (! $existing) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Akun tidak ditemukan.',
            ]);
        }

        // Pastikan password baru berbeda dari password sementara yang sedang dipakai
        $storedHash = (string) ($existing['password'] ?? '');
        if ($storedHash !== '' && (password_verify($newPassword, $storedHash) || $newPassword === $storedHash)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Password baru tidak boleh sama dengan password sementara. Gunakan kombinasi password baru.',
            ]);
        }

        $updatePayload = [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ];
        if ($db->fieldExists('must_change_password', $table)) {
            $updatePayload['must_change_password'] = 0;
        }

        $db->table($table)->where($idCol, $id)->update($updatePayload);

        // Cabut semua sesi lain milik akun ini (pertahankan sesi aktif saat ini)
        $currentJti = ! empty($curr['jti']) ? (string) $curr['jti'] : null;
        (new UserSessionModel($db))->revokeAllForUser($role, $id, 'password_changed', $currentJti);

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'success',
            'message' => 'Password baru berhasil disimpan. Anda kini dapat mengakses dashboard dengan aman.',
            'user'    => array_merge($curr, ['must_change_password' => false]),
        ]);
    }
}
