<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Filters\ApiAuthFilter;
use App\Libraries\JwtHelper;
use App\Models\AuthModel;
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
            return base_url('assets/img/anak/' . $foto);
        }

        return base_url('assets/img/' . $foto);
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
                'message' => 'Username dan password wajib diisi.',
            ]);
        }

        if ($role !== '' && ! in_array($role, ['admin', 'guru', 'orangtua'], true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Role tidak valid.',
            ]);
        }

        $authModel = new AuthModel();
        $user      = $authModel->findUser($input, $role !== '' ? $role : null);

        if (! $user) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Username tidak ditemukan.',
            ]);
        }

        $storedPassword = (string) ($user['password'] ?? '');
        $isValid        = password_verify($pass, $storedPassword) || ($pass === $storedPassword);

        if (! $isValid) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Password salah.',
            ]);
        }

        $foto        = ! empty($user['foto']) ? $user['foto'] : 'default-avatar.jpg';
        $userPayload = [
            'id'       => (int) $user['id'],
            'role'     => $user['role'],
            'username' => $user['username'],
            'nama'     => $user['nama'],
            'foto'     => $foto,
            'foto_url' => $this->getFotoUrl($foto, $user['role']),
        ];

        if ($user['role'] === 'admin') {
            $userPayload['id_admin'] = (int) $user['id'];
        } elseif ($user['role'] === 'guru') {
            $userPayload['id_guru'] = (int) $user['id'];
        } elseif ($user['role'] === 'orangtua') {
            $userPayload['id_anak'] = (int) $user['id'];
            $userPayload['id_ortu'] = ! empty($user['id_ortu']) ? (int) $user['id_ortu'] : null;
        }

        $token = JwtHelper::encode($userPayload, 86400);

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
            'status'  => 'success',
            'message' => 'Login berhasil',
            'token'   => $token,
            'user'    => $userPayload,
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
            $row['id']       = (int) $row['id_admin'];
            $row['id_admin'] = (int) $row['id_admin'];
            $row['role']     = 'admin';
            $row['foto']     = $foto;
            $row['foto_url'] = $this->getFotoUrl($foto, 'admin');

            return $this->response->setStatusCode(200)->setJSON([
                'status' => 'success',
                'user'   => $row,
                'data'   => $row,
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
            $foto            = ! empty($row['foto']) ? $row['foto'] : 'default-avatar.jpg';
            $row['id']       = (int) $row['id_guru'];
            $row['id_guru']  = (int) $row['id_guru'];
            $row['role']     = 'guru';
            $row['foto']     = $foto;
            $row['foto_url'] = $this->getFotoUrl($foto, 'guru');

            return $this->response->setStatusCode(200)->setJSON([
                'status' => 'success',
                'user'   => $row,
                'data'   => $row,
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
            $foto            = ! empty($row['foto']) ? $row['foto'] : 'default-avatar.jpg';
            $row['id']       = (int) $row['id_anak'];
            $row['id_anak']  = (int) $row['id_anak'];
            $row['id_ortu']  = ! empty($row['id_ortu']) ? (int) $row['id_ortu'] : null;
            $row['role']     = 'orangtua';
            $row['nama']     = $row['nama_anak'] ?? 'Orang Tua';
            $row['foto']     = $foto;
            $row['foto_url'] = $this->getFotoUrl($foto, 'orangtua');

            return $this->response->setStatusCode(200)->setJSON([
                'status' => 'success',
                'user'   => $row,
                'data'   => $row,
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
}
