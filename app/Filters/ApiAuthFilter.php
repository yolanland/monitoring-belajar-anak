<?php

namespace App\Filters;

use App\Libraries\JwtHelper;
use App\Models\UserSessionModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * ApiAuthFilter — JWT Bearer Token + Server-Side Session Idle Timeout (30 menit) & Revocation Guard
 */
class ApiAuthFilter implements FilterInterface
{
    /** @var array<string, mixed>|null */
    public static ?array $currentUser = null;

    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return;
        }

        $token      = null;
        $authHeader = $request->getHeaderLine('Authorization');
        if (preg_match('/Bearer\s+(.+)$/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
        } elseif ($request->getGet('token')) {
            $token = trim((string) $request->getGet('token'));
        }

        $user = null;
        if ($token) {
            $user = JwtHelper::decode($token);
        }

        // Validasi sesi sisi server (Idle Timeout 30 menit, Absolute Timeout 12 jam, & Revocation)
        if ($user && ! empty($user['jti'])) {
            try {
                $sessionModel = new UserSessionModel();
                $check        = $sessionModel->validateAndTouch((string) $user['jti']);
                if (! $check['valid']) {
                    return service('response')
                        ->setStatusCode(401)
                        ->setJSON([
                            'status'  => 'error',
                            'code'    => $check['code'],
                            'message' => $check['message'],
                        ]);
                }
            } catch (\Throwable $e) {
                // Jika tabel belum tersedia pada lingkungan uji, lanjutkan validasi standar
            }
        }

        // Fallback to active CI4 session if present (tanpa token JWT)
        if (! $user && ! $token && session()->has('user_id')) {
            $user = [
                'id'       => session('user_id'),
                'role'     => session('user_role') ?? session('role'),
                'username' => session('username'),
                'nama'     => session('user_nama'),
                'foto'     => session('user_foto'),
                'id_admin' => session('id_admin'),
                'id_guru'  => session('id_guru'),
                'id_anak'  => session('id_anak'),
                'id_ortu'  => session('id_ortu'),
            ];
        }

        if (! $user || empty($user['id']) || empty($user['role'])) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'status'  => 'error',
                    'code'    => 'UNAUTHORIZED',
                    'message' => 'Unauthorized: Silakan login terlebih dahulu.',
                ]);
        }

        // Cek status wajib ganti password (after Admin temporary password reset)
        $mustChange = $this->checkMustChangePassword((string) $user['role'], (int) $user['id']);
        $user['must_change_password'] = $mustChange;

        if ($mustChange) {
            $path = strtolower(trim($request->getUri()->getPath(), '/'));
            $allowedWhileMustChange = [
                'auth/me',
                'auth/logout',
                'auth/ping',
                'auth/force-change-password',
            ];
            $isAllowedPath = false;
            foreach ($allowedWhileMustChange as $allowedSuffix) {
                if (str_ends_with($path, $allowedSuffix)) {
                    $isAllowedPath = true;
                    break;
                }
            }

            if (! $isAllowedPath) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'code'    => 'MUST_CHANGE_PASSWORD',
                        'message' => 'Anda wajib membuat password baru terlebih dahulu sebelum mengakses sistem.',
                    ]);
            }
        }

        // Check role authorization if argument passed (e.g. api_auth:admin)
        if (! empty($arguments)) {
            $requiredRole = $arguments[0];
            if (($user['role'] ?? '') !== $requiredRole) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'code'    => 'FORBIDDEN',
                        'message' => 'Forbidden: Anda tidak memiliki akses ke endpoint ini.',
                    ]);
            }
        }

        self::$currentUser = $user;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function checkMustChangePassword(string $role, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $db = \Config\Database::connect();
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
                return false;
            }

            if (! $db->fieldExists('must_change_password', $table)) {
                return false;
            }

            $row = $db->table($table)
                ->select('must_change_password')
                ->where($idCol, $id)
                ->get()
                ->getRowArray();

            return (int) ($row['must_change_password'] ?? 0) === 1;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
