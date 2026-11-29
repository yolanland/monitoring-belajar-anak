<?php

namespace App\Controllers;

use App\Models\AuthModel;

class AuthController extends BaseController
{
    protected AuthModel $authModel;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);
        $this->authModel = new AuthModel();
    }

    /**
     * Tampilkan Frontend React.js SPA (atau fallback Legacy jika index.html belum di-build).
     */
    public function index(): string|\CodeIgniter\HTTP\ResponseInterface|\CodeIgniter\HTTP\RedirectResponse
    {
        $spaFile = FCPATH . 'index.html';
        if (is_file($spaFile)) {
            return $this->response->setContentType('text/html')->setBody(file_get_contents($spaFile));
        }

        if (session()->has('user_id') && session()->has('user_role')) {
            return $this->redirectToDashboard((string) session('user_role'));
        }

        return view('auth/login');
    }

    /**
     * Proses POST login (kompatibel penuh dengan form legacy login.php).
     */
    public function login(): \CodeIgniter\HTTP\RedirectResponse
    {
        $input = trim((string) ($this->request->getPost('nama') ?? $this->request->getPost('username_or_email') ?? ''));
        $pass  = (string) ($this->request->getPost('password') ?? '');
        $role  = trim((string) ($this->request->getPost('role') ?? ''));

        if ($input === '' || $pass === '') {
            return redirect()->to('/')->withInput()
                ->with('login_panel', ($role === 'admin' || $role === 'guru') ? 'admin' : 'orangtua')
                ->with('error', 'Username dan password wajib diisi.');
        }

        if ($role !== '' && ! in_array($role, ['admin', 'guru', 'orangtua'], true)) {
            return redirect()->to('/')->withInput()
                ->with('error', 'Role tidak valid.');
        }

        $user = $this->authModel->findUser($input, $role !== '' ? $role : null);

        if (! $user) {
            return redirect()->to('/')->withInput()
                ->with('login_panel', ($role === 'admin' || $role === 'guru') ? 'admin' : 'orangtua')
                ->with('error', 'Username tidak ditemukan.');
        }

        if (! password_verify($pass, $user['password'])) {
            return redirect()->to('/')->withInput()
                ->with('login_panel', ($user['role'] === 'admin' || $user['role'] === 'guru') ? 'admin' : 'orangtua')
                ->with('error', 'Password salah.');
        }

        // Regenerasi session ID untuk keamanan
        session()->regenerate(true);

        // Set session (kompatibel dengan key CI4 maupun key legacy)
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

        return $this->redirectToDashboard($user['role']);
    }

    /**
     * Proses GET / POST logout — hancurkan session secara aman.
     */
    public function logout(): \CodeIgniter\HTTP\RedirectResponse
    {
        session()->destroy();
        helper('cookie');
        delete_cookie(config('Session')->cookieName ?? 'spk_session');

        return redirect()->to('/')->with('success', 'Anda berhasil logout.');
    }

    /**
     * Redirect ke dashboard sesuai role.
     */
    private function redirectToDashboard(string $role): \CodeIgniter\HTTP\RedirectResponse
    {
        return match ($role) {
            'admin'    => redirect()->to('/admin/dashboard'),
            'guru'     => redirect()->to('/guru/dashboard'),
            'orangtua' => redirect()->to('/orangtua/dashboard'),
            default    => redirect()->to('/')->with('error', 'Role tidak dikenali.'),
        };
    }
}
