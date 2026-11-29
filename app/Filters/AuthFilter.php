<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * AuthFilter
 *
 * Pemeriksaan autentikasi dan otorisasi role di server-side.
 *
 * Penggunaan di Routes.php:
 *   ['filter' => 'auth']          → hanya cek login
 *   ['filter' => 'auth:admin']    → cek login + pastikan role = admin
 *   ['filter' => 'auth:guru']     → cek login + pastikan role = guru
 *   ['filter' => 'auth:orangtua'] → cek login + pastikan role = orangtua
 *
 * Role diperiksa di server — bukan dari input user atau tampilan menu.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // 1. Cek apakah user sudah login
        if (! $session->has('user_id')) {
            return redirect()->to('/')->with('error', 'Silakan login terlebih dahulu.');
        }

        // 2. Jika ada argumen role, periksa kecocokan role di server
        if (! empty($arguments)) {
            $requiredRole = $arguments[0];
            $userRole     = $session->get('user_role');

            if ($userRole !== $requiredRole) {
                return service('response')
                    ->setStatusCode(403)
                    ->setBody(view('errors/html/error_403'));
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada aksi setelah response
    }
}
