<?php

namespace App\Controllers;

use App\Models\UserModel;

class ChangePasswordController extends BaseController
{
    protected UserModel $userModel;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);
        $this->userModel = new UserModel();
    }

    /**
     * Tampilkan form ganti password.
     */
    public function index(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        // Jika must_change_password = 0 dan user belum pernah dipaksa,
        // halaman ini tetap dapat diakses (untuk ganti password sukarela)
        return view('auth/change_password');
    }

    /**
     * Proses ganti password (POST).
     */
    public function update(): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId             = (int) session('user_id');
        $mustChange         = (int) session('must_change_password');
        $role               = (string) session('user_role');

        $rules = [
            'new_password' => [
                'label' => 'Password baru',
                'rules' => 'required|min_length[8]|regex_match[/^(?=.*[A-Z])(?=.*\d).+$/]',
                'errors' => [
                    'required'    => 'Password baru wajib diisi.',
                    'min_length'  => 'Password minimal 8 karakter.',
                    'regex_match' => 'Password harus mengandung minimal 1 huruf kapital dan 1 angka.',
                ],
            ],
            'confirm_password' => [
                'label' => 'Konfirmasi password',
                'rules' => 'required|matches[new_password]',
                'errors' => [
                    'required' => 'Konfirmasi password wajib diisi.',
                    'matches'  => 'Konfirmasi password tidak cocok.',
                ],
            ],
        ];

        // Jika bukan must_change_password (ganti sukarela), wajib verifikasi password lama
        if ($mustChange === 0) {
            $rules['old_password'] = [
                'label' => 'Password lama',
                'rules' => 'required',
                'errors' => ['required' => 'Password lama wajib diisi.'],
            ];
        }

        if (! $this->validate($rules)) {
            return redirect()->to('/ganti-password')->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        // Jika ganti sukarela, verifikasi password lama
        if ($mustChange === 0) {
            $user = $this->userModel->find($userId);
            if (! $user || ! password_verify($this->request->getPost('old_password'), $user['password'])) {
                return redirect()->to('/ganti-password')
                    ->with('error', 'Password lama salah.');
            }
        }

        $newPassword = $this->request->getPost('new_password');
        $hash        = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update password dan reset flag must_change_password
        $this->userModel->update($userId, [
            'password'             => $hash,
            'must_change_password' => 0,
        ]);

        // Update session agar filter tidak redirect lagi
        session()->set('must_change_password', 0);

        return redirect()->to("/{$role}/dashboard")
            ->with('success', 'Password berhasil diubah. Selamat datang!');
    }
}
