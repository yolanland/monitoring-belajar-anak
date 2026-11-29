<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

class PengaturanController extends BaseController
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    protected function getAdminUserData(): array
    {
        $userId   = session('user_id') ?? session('id_admin');
        $username = session('username');

        $user = null;
        if ($userId) {
            $user = $this->db->table('admin')->where('id_admin', $userId)->get()->getRowArray();
        }
        if (! $user && $username) {
            $user = $this->db->table('admin')->where('username', $username)->get()->getRowArray();
        }

        $profile_picture = ! empty($user['foto']) ? $user['foto'] : (session('user_foto') ?: 'default-avatar.jpg');
        $nama            = $user['nama'] ?? session('user_nama') ?? 'Admin';
        $user_role       = 'Admin';

        return [
            'user'            => $user ?? ['nama' => $nama, 'username' => $username ?? '', 'email' => '', 'foto' => $profile_picture],
            'profile_picture' => $profile_picture,
            'nama'            => $nama,
            'user_role'       => $user_role,
        ];
    }

    public function index(): string
    {
        $data = $this->getAdminUserData();
        return view('admin/pengaturan', $data);
    }

    public function update()
    {
        $adminData = $this->getAdminUserData();
        $admin     = $adminData['user'];
        $id_admin  = $admin['id_admin'] ?? session('user_id') ?? session('id_admin');

        if (! $id_admin) {
            return redirect()->to(base_url('login'));
        }

        $aksi = (string) $this->request->getPost('aksi');

        if ($aksi === 'foto') {
            $file = $this->request->getFile('foto');
            if ($file && $file->isValid() && ! $file->hasMoved() && $file->getName() !== '') {
                $ext   = strtolower($file->getClientExtension());
                $valid = ['jpg', 'jpeg', 'png', 'gif'];

                if (! in_array($ext, $valid, true)) {
                    return redirect()->to(base_url('admin/pengaturan?error=' . urlencode('Format foto tidak valid')))
                        ->with('error', 'Format foto tidak valid');
                }

                $foto      = time() . '_' . $file->getClientName();
                $targetDir = FCPATH . 'assets/img/';
                if (! is_dir($targetDir)) {
                    mkdir($targetDir, 0775, true);
                }
                $file->move($targetDir, $foto);

                $rootTargetDir = ROOTPATH . 'assets/img/';
                if (realpath($targetDir) !== realpath($rootTargetDir)) {
                    if (! is_dir($rootTargetDir)) {
                        mkdir($rootTargetDir, 0775, true);
                    }
                    @copy($targetDir . $foto, $rootTargetDir . $foto);
                }

                $this->db->query('UPDATE admin SET foto = ? WHERE id_admin = ?', [$foto, $id_admin]);
                session()->set('user_foto', $foto);

                return redirect()->to(base_url('admin/pengaturan?success=' . urlencode('Foto berhasil diperbarui')))
                    ->with('success', 'Foto berhasil diperbarui');
            }

            return redirect()->to(base_url('admin/pengaturan?error=' . urlencode('Tidak ada foto yang diupload')))
                ->with('error', 'Tidak ada foto yang diupload');
        }

        if ($aksi === 'akun') {
            $nama  = trim((string) $this->request->getPost('nama'));
            $user  = trim((string) $this->request->getPost('username'));
            $email = trim((string) $this->request->getPost('email'));

            $this->db->query(
                'UPDATE admin SET nama = ?, username = ?, email = ? WHERE id_admin = ?',
                [$nama, $user, $email, $id_admin]
            );

            session()->set([
                'username'  => $user,
                'user_nama' => $nama,
            ]);

            return redirect()->to(base_url('admin/pengaturan?success=' . urlencode('Informasi akun berhasil diperbarui')))
                ->with('success', 'Informasi akun berhasil diperbarui');
        }

        if ($aksi === 'password') {
            $old = (string) $this->request->getPost('old');
            $new = (string) $this->request->getPost('new');

            if (! password_verify($old, $admin['password'] ?? '')) {
                return redirect()->to(base_url('admin/pengaturan?error=' . urlencode('Password lama salah')))
                    ->with('error', 'Password lama salah');
            }

            if (strlen($new) < 6) {
                return redirect()->to(base_url('admin/pengaturan?error=' . urlencode('Password baru minimal 6 karakter')))
                    ->with('error', 'Password baru minimal 6 karakter');
            }

            $hash = password_hash($new, PASSWORD_DEFAULT);
            $this->db->query('UPDATE admin SET password = ? WHERE id_admin = ?', [$hash, $id_admin]);

            return redirect()->to(base_url('admin/pengaturan?success=' . urlencode('Password berhasil diubah')))
                ->with('success', 'Password berhasil diubah');
        }

        return redirect()->to(base_url('admin/pengaturan'));
    }
}
