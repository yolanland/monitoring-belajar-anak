<?php

namespace App\Controllers\Orangtua;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;

class PengaturanController extends BaseController
{
    public function index(): string
    {
        $db = \Config\Database::connect();

        $id_anak = (int) (session('id_anak') ?? session('user_id'));
        $id_ortu = (int) session('id_ortu');

        $orangtua = $db->table('orang_tua')
            ->where('id_ortu', $id_ortu)
            ->get()
            ->getRowArray() ?? [];

        $nama_ortu = $orangtua['nama_ortu'] ?? 'Orang Tua';
        $user_role = 'Orang Tua';

        $builderAnak = $db->table('anak a')
            ->select('a.*, k.nama_kelas, o.nama_ortu, o.email, o.no_hp')
            ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
            ->join('orang_tua o', 'a.id_ortu = o.id_ortu', 'left')
            ->where('a.id_anak', $id_anak);

        if ($id_ortu > 0) {
            $builderAnak->where('a.id_ortu', $id_ortu);
        }

        $anak = $builderAnak->get()->getRowArray();

        if (! $anak) {
            $anak = $db->table('anak a')
                ->select('a.*, k.nama_kelas, o.nama_ortu, o.email, o.no_hp')
                ->join('kelas k', 'a.id_kelas = k.id_kelas', 'left')
                ->join('orang_tua o', 'a.id_ortu = o.id_ortu', 'left')
                ->where('a.id_anak', $id_anak)
                ->get()
                ->getRowArray() ?? [];
        }

        $foto = ! empty($anak['foto']) ? $anak['foto'] : 'default-avatar.jpg';

        $data = [
            'orangtua'  => $orangtua,
            'nama_ortu' => $nama_ortu,
            'user_role' => $user_role,
            'anak'      => $anak,
            'foto'      => $foto,
        ];

        return view('orangtua/pengaturan', $data);
    }

    public function update(): RedirectResponse
    {
        $db = \Config\Database::connect();

        $id_anak = (int) (session('id_anak') ?? session('user_id'));
        $id_ortu = (int) session('id_ortu');
        $aksi    = (string) ($this->request->getPost('aksi') ?? '');

        if (! $aksi || ! $id_anak) {
            return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Data tidak valid');
        }

        $builderAnak = $db->table('anak')->where('id_anak', $id_anak);
        if ($id_ortu > 0) {
            $builderAnak->where('id_ortu', $id_ortu);
        }

        $data = $builderAnak->get()->getRowArray();

        if (! $data) {
            return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Akses ditolak');
        }

        if ($aksi === 'foto') {
            $file = $this->request->getFile('foto');

            if ($file && $file->isValid() && ! $file->hasMoved()) {
                $ext   = strtolower($file->getClientExtension() ?: pathinfo($file->getName(), PATHINFO_EXTENSION));
                $valid = ['jpg', 'jpeg', 'png'];

                if (! in_array($ext, $valid, true)) {
                    return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Format foto salah');
                }

                if ($file->getSize() > 2 * 1024 * 1024) {
                    return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Ukuran foto maksimal 2MB');
                }

                $namaBaru = 'anak_' . time() . '.' . $ext;

                $fcDir   = rtrim(FCPATH, '\\/') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'anak' . DIRECTORY_SEPARATOR;
                $rootDir = rtrim(ROOTPATH, '\\/') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'anak' . DIRECTORY_SEPARATOR;

                if (! is_dir($fcDir)) {
                    mkdir($fcDir, 0777, true);
                }
                if (! is_dir($rootDir)) {
                    mkdir($rootDir, 0777, true);
                }

                $file->move($fcDir, $namaBaru);

                if (realpath($fcDir) !== realpath($rootDir)) {
                    @copy($fcDir . $namaBaru, $rootDir . $namaBaru);
                }

                if (! empty($data['foto']) && $data['foto'] !== 'default-avatar.jpg') {
                    if (is_file($fcDir . $data['foto'])) {
                        @unlink($fcDir . $data['foto']);
                    }
                    if (is_file($rootDir . $data['foto'])) {
                        @unlink($rootDir . $data['foto']);
                    }
                }

                $db->table('anak')
                    ->where('id_anak', $id_anak)
                    ->update(['foto' => $namaBaru]);

                session()->set('user_foto', $namaBaru);
            }

            return redirect()->to(base_url('orangtua/pengaturan'))->with('success', 'Foto berhasil diubah');
        }

        if ($aksi === 'akun') {
            $username  = trim((string) $this->request->getPost('username'));
            $nama      = trim((string) $this->request->getPost('nama'));
            $panggilan = trim((string) $this->request->getPost('nama_panggilan'));

            if ($username === '' || $nama === '') {
                return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Field tidak boleh kosong');
            }

            $cek = $db->query("
                SELECT id_anak FROM anak 
                WHERE LOWER(username) = LOWER(?) 
                  AND id_anak != ?
            ", [$username, $id_anak])->getRowArray();

            if ($cek) {
                return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Username sudah digunakan');
            }

            $db->table('anak')
                ->where('id_anak', $id_anak)
                ->update([
                    'username'       => $username,
                    'nama_anak'      => $nama,
                    'nama_panggilan' => $panggilan,
                ]);

            session()->set([
                'user_nama' => $nama,
                'username'  => $username,
            ]);

            return redirect()->to(base_url('orangtua/pengaturan'))->with('success', 'Data akun diperbarui');
        }

        if ($aksi === 'password') {
            $old = (string) $this->request->getPost('old');
            $new = (string) $this->request->getPost('new');

            if (strlen($new) < 6) {
                return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Password minimal 6 karakter');
            }

            if (! password_verify($old, $data['password'])) {
                return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Password lama salah');
            }

            $hash = password_hash($new, PASSWORD_DEFAULT);

            $db->table('anak')
                ->where('id_anak', $id_anak)
                ->update(['password' => $hash]);

            return redirect()->to(base_url('orangtua/pengaturan'))->with('success', 'Password berhasil diganti');
        }

        return redirect()->to(base_url('orangtua/pengaturan'))->with('error', 'Aksi tidak dikenali');
    }
}
