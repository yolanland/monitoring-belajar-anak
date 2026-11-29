<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;

class PengaturanController extends BaseController
{
    public function index(): string
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));

        $user = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray() ?? [];
        $profile_picture = !empty($user['foto']) ? $user['foto'] : 'default-avatar.jpg';
        $nama = $user['nama'] ?? session('user_nama') ?? 'Guru';
        $user_role = 'Guru';

        return view('guru/pengaturan', [
            'user'            => $user,
            'profile_picture' => $profile_picture,
            'nama'            => $nama,
            'user_role'       => $user_role,
        ]);
    }

    public function update(): RedirectResponse
    {
        $db = \Config\Database::connect();
        $id_guru = (int) (session('id_guru') ?? session('user_id'));
        $aksi = (string) ($this->request->getPost('aksi') ?? '');

        $guru = $db->query("SELECT * FROM guru WHERE id_guru = ?", [$id_guru])->getRowArray();
        if (!$guru) {
            return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Data guru tidak ditemukan')))
                ->with('error', 'Data guru tidak ditemukan');
        }

        if ($aksi === 'foto') {
            $file = $this->request->getFile('foto');
            if (!$file || !$file->isValid()) {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('File foto tidak valid')))
                    ->with('error', 'File foto tidak valid');
            }

            $allowed = ['jpg', 'jpeg', 'png'];
            $ext = strtolower($file->getClientExtension());

            if (!in_array($ext, $allowed, true)) {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Format foto harus JPG, JPEG, atau PNG')))
                    ->with('error', 'Format foto harus JPG, JPEG, atau PNG');
            }

            if ($file->getSize() > 2 * 1024 * 1024) {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Ukuran foto maksimal 2MB')))
                    ->with('error', 'Ukuran foto maksimal 2MB');
            }

            $newName = 'guru_' . time() . '.' . $ext;
            $publicFolder = FCPATH . 'assets/img/';
            $rootFolder   = ROOTPATH . 'assets/img/';

            if (!is_dir($publicFolder)) {
                mkdir($publicFolder, 0777, true);
            }

            if (!$file->move($publicFolder, $newName)) {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Gagal upload foto')))
                    ->with('error', 'Gagal upload foto');
            }

            if (realpath($publicFolder) !== realpath($rootFolder)) {
                if (!is_dir($rootFolder)) {
                    mkdir($rootFolder, 0777, true);
                }
                @copy($publicFolder . $newName, $rootFolder . $newName);
            }

            if (!empty($guru['foto']) && $guru['foto'] !== 'default-avatar.jpg') {
                if (is_file($publicFolder . $guru['foto'])) {
                    @unlink($publicFolder . $guru['foto']);
                }
                if (is_file($rootFolder . $guru['foto'])) {
                    @unlink($rootFolder . $guru['foto']);
                }
            }

            $db->query("UPDATE guru SET foto = ? WHERE id_guru = ?", [$newName, $id_guru]);
            session()->set('user_foto', $newName);

            return redirect()->to(base_url('guru/pengaturan?success=' . urlencode('Foto profil berhasil diperbarui')))
                ->with('success', 'Foto profil berhasil diperbarui');
        }

        if ($aksi === 'akun') {
            $nama     = trim((string) $this->request->getPost('nama'));
            $username = trim((string) $this->request->getPost('username'));
            $email    = trim((string) $this->request->getPost('email'));

            if ($nama === '' || $username === '') {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Nama dan Username wajib diisi')))
                    ->with('error', 'Nama dan Username wajib diisi');
            }

            $cek = $db->query("
                SELECT id_guru FROM guru 
                WHERE username = ? AND id_guru != ?
            ", [$username, $id_guru])->getRowArray();

            if ($cek) {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Username sudah digunakan')))
                    ->with('error', 'Username sudah digunakan');
            }

            $db->query("
                UPDATE guru SET
                    nama = ?,
                    username = ?,
                    email = ?
                WHERE id_guru = ?
            ", [$nama, $username, $email, $id_guru]);

            session()->set([
                'user_nama' => $nama,
                'username'  => $username,
            ]);

            return redirect()->to(base_url('guru/pengaturan?success=' . urlencode('Informasi akun berhasil diperbarui')))
                ->with('success', 'Informasi akun berhasil diperbarui');
        }

        if ($aksi === 'password') {
            $old = (string) ($this->request->getPost('old') ?? '');
            $new = (string) ($this->request->getPost('new') ?? '');

            if ($old === '' || $new === '') {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Password lama dan baru wajib diisi')))
                    ->with('error', 'Password lama dan baru wajib diisi');
            }

            if (strlen($new) < 6) {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Password baru minimal 6 karakter')))
                    ->with('error', 'Password baru minimal 6 karakter');
            }

            if (!password_verify($old, $guru['password'])) {
                return redirect()->to(base_url('guru/pengaturan?error=' . urlencode('Password lama salah')))
                    ->with('error', 'Password lama salah');
            }

            $new_password = password_hash($new, PASSWORD_DEFAULT);
            $db->query("UPDATE guru SET password = ? WHERE id_guru = ?", [$new_password, $id_guru]);

            return redirect()->to(base_url('guru/pengaturan?success=' . urlencode('Password berhasil diubah')))
                ->with('success', 'Password berhasil diubah');
        }

        return redirect()->to(base_url('guru/pengaturan'));
    }
}
