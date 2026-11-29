<?php

namespace App\Filters;

use App\Libraries\JwtHelper;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * ApiAuthFilter — Stateless JWT Bearer Token (+ Session Fallback) Auth for RESTful API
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

        $token = null;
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

        // Fallback to active CI4 session if present
        if (! $user && session()->has('user_id')) {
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
                    'message' => 'Unauthorized: Silakan login terlebih dahulu.',
                ]);
        }

        // Check role authorization if argument passed (e.g. api_auth:admin)
        if (! empty($arguments)) {
            $requiredRole = $arguments[0];
            if (($user['role'] ?? '') !== $requiredRole) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Forbidden: Anda tidak memiliki akses ke endpoint ini.',
                    ]);
            }
        }

        self::$currentUser = $user;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}

